<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Enums\UserRole;
use App\Exceptions\ComponentInUseException;
use App\Exceptions\MediaInUseException;
use App\Filament\Resources\DesignComponents\Pages\CreateDesignComponent;
use App\Filament\Resources\DesignComponents\Pages\EditDesignComponent;
use App\Filament\Resources\DesignComponents\Pages\ListDesignComponents;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\DesignComponent;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\ReplicateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ComponentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    protected function admin(): User
    {
        return User::factory()->create(['role' => UserRole::SiteAdmin]);
    }

    protected function editor(): User
    {
        return User::factory()->create(['role' => UserRole::ContentEditor]);
    }

    protected function imageCard(): DesignComponent
    {
        return DesignComponent::firstWhere('name', 'Image card'); // made by the migration
    }

    protected function image(string $title): MediaAsset
    {
        $asset = MediaAsset::create(['title' => $title, 'alt_text' => "$title alt"]);
        $asset->addMedia(UploadedFile::fake()->image(strtolower($title).'.png'))->toMediaCollection('file', 'public');

        return $asset;
    }

    protected function gridPage(array $data): Page
    {
        return Page::create([
            'title' => 'Home', 'status' => PageStatus::Published, 'is_homepage' => true, 'template' => PageTemplate::Sections,
            'sections' => [['type' => 'card_grid', 'data' => $data]],
        ]);
    }

    // ── Rendering ────────────────────────────────────────────────────────────

    public function test_card_grid_renders_the_image_card_with_each_cards_content(): void
    {
        $photo = $this->image('Garden');
        $this->gridPage([
            'heading' => 'What’s on', 'component_id' => $this->imageCard()->id, 'columns' => 2,
            'cards' => [
                ['slots' => [
                    'image' => ['image_id' => $photo->id],
                    'title' => ['text' => 'Bible class'],
                    'text' => ['body' => ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Wednesdays at 7.']]]]]],
                    'button' => ['url' => '/bible-class'],
                ]],
                ['slots' => ['title' => ['text' => 'Youth group'], 'button' => ['label' => 'Find out more', 'url' => 'https://example.com/youth']]],
            ],
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<section class="cms-card-grid">', $html);
        $this->assertStringContainsString('class="cms-cards is-cols-2" style="--cms-card-columns: 2"', $html);
        $this->assertSame(2, substr_count($html, 'class="cms-card"'));
        $this->assertMatchesRegularExpression('#<h3 class="cms-el cms-el-heading"[^>]*>Bible class</h3>#', $html);
        $this->assertStringContainsString('Wednesdays at 7.', $html);
        $this->assertStringContainsString('alt="Garden alt"', $html);
        // Button: label defaults to the component's "Read more"; external links open in a new tab.
        $this->assertMatchesRegularExpression('#href="/bible-class"\s*>Read more</a>#', $html);
        $this->assertMatchesRegularExpression('#href="https://example.com/youth"\s+target="_blank" rel="noopener"\s*>Find out more</a>#', $html);
        // The second card has no image (no default either) and no text: those are left out.
        $this->assertSame(1, substr_count($html, 'cms-img-frame'));
        $this->assertStringNotContainsString('cms-img-placeholder', $html);
    }

    public function test_changing_a_component_changes_every_card_using_it(): void
    {
        $card = $this->imageCard();
        $this->gridPage(['component_id' => $card->id, 'cards' => [['slots' => ['title' => ['text' => 'One']]]]]);

        $elements = $card->elements;
        $elements[1]['data']['level'] = 'h4';
        $elements[] = ['type' => 'icon', 'data' => ['key' => 'star', 'icon' => '★', 'size' => 'large']];
        $card->update(['elements' => $elements, 'container' => ['background' => 'stone', 'border' => 'accent', 'radius' => 'large', 'shadow' => 'none']]);

        $html = $this->get('/')->getContent();
        $this->assertMatchesRegularExpression('#<h4 class="cms-el cms-el-heading"[^>]*>One</h4>#', $html);
        $this->assertStringContainsString('★', $html);
        $this->assertMatchesRegularExpression('#class="cms-card has-border-accent" style="background-color: var\(--cms-color-stone\); --cms-card-pad: 1.5rem; border-radius: 20px; box-shadow: none; --cms-card-border: var\(--cms-stone\);"#', $html);
    }

    public function test_tampered_values_and_unsafe_links_are_never_output(): void
    {
        $card = DesignComponent::create([
            'name' => 'Bad',
            'container' => ['background' => 'red;}', 'padding' => '1px', 'shadow' => '"><script>', 'align' => 'justify'],
            'elements' => [
                ['type' => 'heading', 'data' => ['key' => 'h', 'slot' => true, 'level' => 'script', 'size' => '99px', 'color' => 'x;y', 'font' => "'; color: red"]],
                ['type' => 'button', 'data' => ['key' => 'b', 'slot' => true, 'label' => 'Go', 'url' => '/ok']],
                ['type' => 'image', 'data' => ['key' => 'i', 'shape' => 'height: 9999px', 'width' => 'calc(1)', 'image_id' => 'nope']],
                ['type' => 'evil', 'data' => ['x' => '<script>']],
            ],
        ]);
        $this->gridPage(['component_id' => $card->id, 'columns' => '"><script>', 'cards' => [
            ['slots' => ['h' => ['text' => '<img src=x onerror=alert(1)>'], 'b' => ['url' => 'javascript:alert(1)']]],
            ['slots' => ['b' => ['url' => '//evil.example']]],
        ]]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('evil.example', $html);
        $this->assertStringNotContainsString('9999px', $html);
        $this->assertStringNotContainsString('red;}', $html);
        $this->assertMatchesRegularExpression('#<h3 class="cms-el cms-el-heading"\s*>#', $html, 'Unknown level falls back to h3, no styles');
        $this->assertStringContainsString('--cms-card-columns: 3', $html);
        $this->assertSame(0, substr_count($html, '>Go</a>'), 'Buttons with unsafe links are left out');
    }

    public function test_grid_with_a_missing_component_renders_nothing(): void
    {
        $this->gridPage(['component_id' => 999, 'cards' => [['slots' => []]]]);

        $this->get('/')->assertOk()->assertDontSee('cms-card-grid', false);
    }

    // ── Admin: building components ───────────────────────────────────────────

    public function test_only_site_admins_can_open_components(): void
    {
        $this->actingAs($this->editor());
        $this->get(route('filament.admin.resources.components.index'))->assertForbidden();

        $this->actingAs($this->admin());
        $this->get(route('filament.admin.resources.components.index'))->assertOk()->assertSee('Image card');
        $this->get(route('filament.admin.resources.components.edit', $this->imageCard()))
            ->assertOk()
            ->assertSee('Card style')
            ->assertSee('Preview')
            ->assertSee('srcdoc=', false);
    }

    public function test_admin_builds_a_component_with_a_row_and_the_preview_shows_it(): void
    {
        $this->actingAs($this->admin());

        $lw = Livewire::test(CreateDesignComponent::class)
            ->fillForm([
                'name' => 'Profile',
                'container' => ['background' => 'warm-white', 'border' => 'thin', 'padding' => 'large'],
                'elements' => [
                    ['type' => 'row', 'data' => ['key' => 'r', 'gap' => 'medium', 'vertical' => 'center', 'stack' => true, 'children' => [
                        ['type' => 'image', 'data' => ['key' => 'photo', 'slot' => true, 'slot_label' => 'Photo', 'shape' => 'square', 'fit' => 'cover', 'width' => 'small', 'radius' => 'large']],
                        ['type' => 'heading', 'data' => ['key' => 'name', 'slot' => true, 'slot_label' => 'Name', 'level' => 'h3', 'size' => 'small', 'weight' => 'bold']],
                    ]]],
                    ['type' => 'divider', 'data' => ['key' => 'd', 'width' => 'full', 'color' => 'gold']],
                    ['type' => 'text', 'data' => ['key' => 'bio', 'slot' => true, 'slot_label' => 'Bio', 'size' => 'small', 'italic' => true]],
                ],
            ]);

        // The live preview renders the component (with sample content) as it's built.
        $preview = html_entity_decode($lw->html());
        $this->assertStringContainsString('cms-el cms-el-row stacks', $preview);
        $this->assertStringContainsString('Card title', $preview);
        $this->assertStringContainsString('cms-img-placeholder', $preview);

        $lw->call('create')->assertHasNoFormErrors();

        $component = DesignComponent::firstWhere('name', 'Profile');
        $this->assertSame(['photo', 'name', 'bio'], array_map(fn ($e) => $e['data']['key'], $component->slots()), 'Slots inside rows count');
        $this->assertSame(auth()->id(), $component->created_by);
    }

    public function test_component_form_rejects_unknown_style_values_and_unsafe_links(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateDesignComponent::class)
            ->fillForm([
                'name' => 'Bad',
                'container' => ['shadow' => 'huge', 'background' => 'not-a-colour'],
                'elements' => [['type' => 'button', 'data' => ['key' => 'b', 'label' => 'Go', 'url' => 'javascript:alert(1)']]],
            ])
            ->call('create')
            ->assertHasFormErrors(['container.shadow', 'container.background']);

        $this->assertNull(DesignComponent::firstWhere('name', 'Bad'));
    }

    public function test_admin_duplicates_a_component(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ListDesignComponents::class)
            ->callAction(TestAction::make(ReplicateAction::class)->table($this->imageCard()));

        $copy = DesignComponent::firstWhere('name', 'Image card (copy)');
        $this->assertNotNull($copy);
        $this->assertEquals($this->imageCard()->elements, $copy->elements);
    }

    public function test_component_in_use_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin());
        $used = $this->imageCard();
        $unused = DesignComponent::create(['name' => 'Spare', 'elements' => []]);
        $this->gridPage(['component_id' => $used->id, 'cards' => []]);

        Livewire::test(ListDesignComponents::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($used))
            ->assertNotified('Component is in use');
        $this->assertModelExists($used);
        $this->assertThrows(fn () => $used->delete(), ComponentInUseException::class);

        Livewire::test(EditDesignComponent::class, ['record' => $unused->getRouteKey()])->callAction(DeleteAction::class);
        $this->assertModelMissing($unused);
    }

    public function test_image_used_as_a_components_fixed_image_cannot_be_deleted(): void
    {
        $logo = $this->image('Logo');
        DesignComponent::create(['name' => 'Badge', 'elements' => [['type' => 'row', 'data' => ['children' => [
            ['type' => 'image', 'data' => ['key' => 'l', 'image_id' => $logo->id]],
        ]]]]]);

        $this->assertSame(['Component “Badge”'], MediaAsset::usage()[$logo->id]);
        $this->assertThrows(fn () => $logo->delete(), MediaInUseException::class);
    }

    // ── Page builder: using components ───────────────────────────────────────

    public function test_editor_adds_a_card_grid_and_fills_cards_from_the_components_slots(): void
    {
        $this->actingAs($this->editor());
        $photo = $this->image('Hall');
        $page = Page::create(['title' => 'Events', 'status' => PageStatus::Draft, 'template' => PageTemplate::Sections, 'sections' => [
            ['type' => 'card_grid', 'data' => ['component_id' => $this->imageCard()->id, 'columns' => 3, 'cards' => [['slots' => []]]]],
        ]]);

        $this->get(PageResource::getUrl('edit', ['record' => $page]))
            ->assertOk()
            ->assertSee('Card design')
            ->assertSee('Title')                  // slot field names from the component
            ->assertSee('Button: link');

        $lw = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);
        $section = array_key_first($lw->get('data.sections'));
        $cards = "data.sections.{$section}.data.cards";
        $first = array_key_first($lw->get($cards));

        $lw->set("{$cards}.{$first}.slots.title.text", 'Open day')
            ->set("{$cards}.{$first}.slots.image.image_id", $photo->id)
            ->set("{$cards}.{$first}.slots.button.url", 'javascript:alert(1)')
            ->call('save')
            ->assertHasFormErrors(["sections.{$section}.data.cards.{$first}.slots.button.url"]);

        $lw->set("{$cards}.{$first}.slots.button.url", '/open-day')
            ->call('save')
            ->assertHasNoFormErrors();

        $slots = $page->fresh()->sections[0]['data']['cards'][0]['slots'];
        $this->assertSame('Open day', $slots['title']['text']);
        $this->assertSame('/open-day', $slots['button']['url']);
        $this->assertSame([$photo->id], MediaAsset::idsIn($page->fresh()->sections), 'Card images are tracked by the Media Library');
    }

    public function test_rich_text_deep_inside_cards_and_rows_can_be_edited(): void
    {
        // Regression: card text lives 9 levels deep, and the rich-text editor sends
        // updates deeper still (lists, links), past Livewire's default limit of 10.
        $this->actingAs($this->admin());
        $page = Page::create(['title' => 'Events', 'status' => PageStatus::Draft, 'template' => PageTemplate::Sections, 'sections' => [
            ['type' => 'card_grid', 'data' => ['component_id' => $this->imageCard()->id, 'columns' => 3, 'cards' => [['slots' => []]]]],
        ]]);

        $lw = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);
        $section = array_key_first($lw->get('data.sections'));
        $card = array_key_first($lw->get("data.sections.{$section}.data.cards"));
        $body = "data.sections.{$section}.data.cards.{$card}.slots.text.body";

        $lw->set($body, ['type' => 'doc', 'content' => [['type' => 'bulletList', 'content' => [['type' => 'listItem', 'content' => [
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Bring a friend', 'marks' => [['type' => 'link', 'attrs' => ['href' => '/visit']]]]]],
        ]]]]]])
            ->set("{$body}.content.0.content.0.content.0.content.0.marks.0.attrs.href", '/welcome')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertStringContainsString('/welcome', json_encode($page->fresh()->sections));

        // Text inside a row in the component designer is just as deep.
        $lw = Livewire::test(EditDesignComponent::class, ['record' => $this->imageCard()->getRouteKey()]);
        $lw->set('data.elements.r', ['type' => 'row', 'data' => ['key' => 'r', 'children' => ['t' => ['type' => 'text', 'data' => ['key' => 't']]]]])
            ->set('data.elements.r.data.children.t.data.body.content.0.content.0.text', 'Deep')
            ->assertHasNoErrors();
    }

    public function test_profile_card_is_ready_made_with_photo_name_role_bio_and_contact(): void
    {
        $profile = DesignComponent::firstWhere('name', 'Profile card');
        $this->assertSame(['photo', 'name', 'role', 'bio', 'contact'], array_map(fn ($e) => $e['data']['key'], $profile->slots()));

        $this->gridPage(['component_id' => $profile->id, 'cards' => [
            ['slots' => ['name' => ['text' => 'Jane Smith'], 'role' => ['text' => 'Sunday school']]],
            ['slots' => ['name' => ['text' => 'Tom Lee'], 'contact' => ['label' => 'Email Tom', 'url' => 'mailto:tom@example.com']]],
        ]]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('cms-el cms-el-row', $html);
        $this->assertMatchesRegularExpression('#<p class="cms-el cms-el-heading"[^>]*font-size: 0.9rem[^>]*>Sunday school</p>#', $html);
        $this->assertMatchesRegularExpression('#href="/contact"\s*>Contact →</a>#', $html, 'Default link and label');
        $this->assertMatchesRegularExpression('#href="mailto:tom@example.com"\s*>Email Tom →</a>#', $html);
    }

    public function test_card_text_saved_as_html_renders_as_html_not_as_visible_tags(): void
    {
        // Regression: the rich editor saves HTML strings, which were escaped and showed "<p>".
        $card = $this->imageCard();
        $elements = $card->elements;
        $elements[2]['data']['body'] = '<p>Default text</p>';
        $card->update(['elements' => $elements]);

        $this->gridPage(['component_id' => $card->id, 'cards' => [
            ['slots' => ['text' => ['body' => '<p>Bible Class Thursdays at <strong>7:30pm</strong> on Zoom</p><script>alert(1)</script>']]],
            ['slots' => ['text' => ['body' => '<p></p>']]],          // emptied editor: use the default
        ]]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<p>Bible Class Thursdays at <strong>7:30pm</strong> on Zoom</p>', $html);
        $this->assertStringNotContainsString('&lt;p&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringContainsString('<p>Default text</p>', $html);
    }
}
