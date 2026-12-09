<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Enums\UserRole;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\User;
use App\Support\Ai\AiException;
use App\Support\Ai\ClaudeClient;
use App\Support\Ai\PageDrafter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class AiDraftTest extends TestCase
{
    use RefreshDatabase;

    /** Requests the fake received, for assertions. */
    public array $requests = [];

    /** Binds a fake Claude client that returns $reply (or throws it). */
    protected function fakeClaude(array|AiException $reply): void
    {
        $test = $this;

        $this->app->instance(ClaudeClient::class, new class($reply, $test) extends ClaudeClient
        {
            public function __construct(private array|AiException $reply, private AiDraftTest $test) {}

            public function configured(): bool
            {
                return true;
            }

            public function json(string $system, string $prompt, array $schema, int $maxTokens = 16000): array
            {
                $this->test->requests[] = compact('system', 'prompt', 'schema');

                if ($this->reply instanceof AiException) {
                    throw $this->reply;
                }

                return $this->reply;
            }
        });
    }

    /** A section as Claude returns it: every field present, unused ones empty. */
    protected function reply(array $section): array
    {
        return [
            'type' => 'text', 'eyebrow' => '', 'heading' => '', 'heading_emphasis' => '', 'text' => '', 'body' => '',
            'details' => '', 'image_id' => 0, 'image_alt' => '', 'image_position' => 'left', 'style' => 'dark',
            'divider' => false, 'button_label' => '', 'button_url' => '', 'items' => [], 'anchor' => '', 'background' => '',
            ...$section,
        ];
    }

    public function test_tests_never_have_a_real_api_key(): void
    {
        $this->assertEmpty(config('services.anthropic.key'));
        $this->assertFalse((new ClaudeClient)->configured());
    }

    public function test_reply_is_mapped_to_page_builder_sections(): void
    {
        $image = MediaAsset::create(['title' => 'Church building', 'alt_text' => 'Our hall']);

        $this->fakeClaude(['title' => 'Home', 'meta_description' => 'Welcome.', 'sections' => [
            $this->reply(['type' => 'hero', 'image_id' => $image->id, 'eyebrow' => 'Welcome', 'heading' => 'Our church', 'text' => 'Hello.', 'button_label' => 'Visit', 'button_url' => '#visit']),
            $this->reply(['type' => 'services', 'heading' => 'Join us', 'body' => '<p>Every <strong>Sunday</strong>.</p>', 'anchor' => 'Visit Us', 'background' => 'cream', 'items' => [
                ['icon' => '⛪', 'title' => 'In person', 'text' => '', 'note' => '', 'button_label' => '', 'button_url' => '',
                    'details' => [['label' => 'Where', 'value' => "[Street address]\n[Town]"], ['label' => '', 'value' => 'dropped']]],
                ['icon' => '💻', 'title' => 'On Zoom', 'text' => '', 'details' => [], 'note' => 'Meeting ID: [ID]', 'button_label' => 'Join', 'button_url' => '#'],
            ]]),
            $this->reply(['type' => 'image_text', 'image_id' => $image->id, 'image_position' => 'right', 'heading' => 'Who are we?', 'body' => '<p>Hi</p>', 'button_label' => 'More', 'button_url' => '/about']),
        ]]);

        $draft = app(PageDrafter::class)->draft('A church front page');

        $this->assertSame('Home', $draft['title']);
        $this->assertSame('Welcome.', $draft['meta_description']);
        [$hero, $services, $imageText] = $draft['sections'];

        $this->assertSame('hero', $hero['type']);
        $this->assertSame($image->id, $hero['data']['background_image_id']);
        $this->assertNull($hero['data']['heading_emphasis']);
        $this->assertSame('#visit', $hero['data']['button_url']);

        $this->assertSame('<p>Every <strong>Sunday</strong>.</p>', $services['data']['intro']);
        $this->assertSame('visit-us', $services['data']['anchor']);
        $this->assertSame(['background' => 'cream'], $services['data']['design']);
        $this->assertCount(2, $services['data']['cards']);
        $this->assertSame([['label' => 'Where', 'value' => "[Street address]\n[Town]"]], $services['data']['cards'][0]['details']);
        $this->assertSame('Meeting ID: [ID]', $services['data']['cards'][1]['note']);

        $this->assertSame('right', $imageText['data']['image_position']);
        $this->assertSame('/about', $imageText['data']['link_url']);
        $this->assertSame('More', $imageText['data']['link_label']);

        // The prompt lists the Media Library and the theme colours.
        $this->assertStringContainsString("{$image->id}: Church building — Our hall", $this->requests[0]['system']);
        $this->assertStringContainsString('cream', $this->requests[0]['system']);
        $this->assertSame('A church front page', $this->requests[0]['prompt']);
    }

    public function test_unsafe_or_unknown_values_are_dropped(): void
    {
        $this->fakeClaude(['title' => '<b>Home</b>', 'meta_description' => '', 'sections' => [
            $this->reply(['type' => 'text', 'heading' => 'Hi', 'background' => 'hotpink',
                'body' => '<p onclick="x()">ok</p><script>alert(1)</script><p><a href="javascript:alert(2)">x</a></p><img src=x onerror=alert(3)>']),
            $this->reply(['type' => 'hero', 'heading' => 'Hero', 'image_id' => 999, 'button_label' => 'Go', 'button_url' => 'javascript:alert(1)']),
            $this->reply(['type' => 'no_such_type', 'heading' => 'x']),
            $this->reply(['type' => 'text', 'heading' => '']),
            $this->reply(['type' => 'features', 'heading' => 'Empty']),
            $this->reply(['type' => 'contact_form', 'heading' => 'Write to us', 'anchor' => 'other']),
            $this->reply(['type' => 'contact_form', 'heading' => 'Second form']),
        ]]);

        $draft = app(PageDrafter::class)->draft('Anything');

        $this->assertSame('Home', $draft['title']);
        $this->assertNull($draft['meta_description']);
        $this->assertSame(['text', 'hero', 'contact_form'], array_column($draft['sections'], 'type'));

        [$text, $hero, $form] = $draft['sections'];
        $this->assertStringNotContainsString('script', $text['data']['body']);
        $this->assertStringNotContainsString('onclick', $text['data']['body']);
        $this->assertStringNotContainsString('javascript', $text['data']['body']);
        $this->assertStringNotContainsString('<img', $text['data']['body']);
        $this->assertSame([], $text['data']['design']);
        $this->assertNull($hero['data']['background_image_id']);
        $this->assertNull($hero['data']['button_url']);
        $this->assertSame('contact-form', $form['data']['anchor']);
    }

    public function test_reply_without_usable_sections_fails(): void
    {
        $this->fakeClaude(['title' => 'Home', 'meta_description' => '', 'sections' => [$this->reply(['type' => 'text'])]]);

        $this->expectException(AiException::class);
        app(PageDrafter::class)->draft('Anything');
    }

    public function test_action_saves_a_draft_and_opens_it(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::ContentEditor]));
        $this->fakeClaude(['title' => 'Welcome', 'meta_description' => 'Hi.', 'sections' => [
            $this->reply(['type' => 'text', 'heading' => 'Hello', 'body' => '<p>Hi</p>', 'divider' => true]),
        ]]);

        Livewire::test(ListPages::class)
            ->callAction('draftWithAi', ['description' => 'A welcome page for visitors'])
            ->assertHasNoActionErrors()
            ->assertRedirect();

        $page = Page::sole();
        $this->assertSame('Welcome', $page->title);
        $this->assertSame('welcome', $page->slug);
        $this->assertSame(PageStatus::Draft, $page->status);
        $this->assertSame(PageTemplate::Sections, $page->template);
        $this->assertSame('Hello', $page->sections[0]['data']['heading']);

        $this->get('/admin/pages/'.$page->slug.'/edit')->assertOk()->assertSee('Hello');
    }

    public function test_action_reports_failures_and_saves_nothing(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::SiteAdmin]));
        $this->fakeClaude(new AiException('Claude declined this request.'));

        Livewire::test(ListPages::class)
            ->callAction('draftWithAi', ['description' => 'A welcome page for visitors'])
            ->assertNotified('No draft written');

        $this->assertSame(0, Page::count());
    }

    public function test_action_is_rate_limited(): void
    {
        config(['services.anthropic.drafts_per_hour' => 1]);
        $user = User::factory()->create(['role' => UserRole::SiteAdmin]);
        $this->actingAs($user);
        RateLimiter::hit('ai-draft:'.$user->id, 3600);
        $this->fakeClaude(['title' => 'x', 'meta_description' => '', 'sections' => []]);

        Livewire::test(ListPages::class)
            ->callAction('draftWithAi', ['description' => 'A welcome page for visitors'])
            ->assertNotified('Too many AI drafts');

        $this->assertSame([], $this->requests);
    }

    public function test_action_is_hidden_without_an_api_key(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::SiteAdmin]));

        Livewire::test(ListPages::class)->assertActionHidden('draftWithAi');
    }
}
