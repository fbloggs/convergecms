<?php

namespace Tests\Feature\Admin;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Enums\UserRole;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Page;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** The check-mark "Save page" button on each page-builder section. */
class SectionSaveTest extends TestCase
{
    use RefreshDatabase;

    protected function page(): Page
    {
        return Page::create([
            'title' => 'Welcome', 'status' => PageStatus::Draft, 'template' => PageTemplate::Sections,
            'sections' => [
                ['type' => 'text', 'data' => ['heading' => 'First']],
                ['type' => 'text', 'data' => ['heading' => 'Second']],
            ],
        ]);
    }

    public function test_section_check_mark_saves_the_whole_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::ContentEditor]));
        $page = $this->page();

        $lw = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);
        [$first, $second] = array_keys($lw->get('data.sections'));

        $lw->set("data.sections.{$first}.data.heading", 'First, edited')
            ->set("data.sections.{$second}.data.design.padding_top", 'small')
            ->set('data.title', 'Welcome home')
            ->callAction(TestAction::make('savePage')->schemaComponent('sections')->arguments(['item' => $first]))
            ->assertHasNoErrors()
            ->assertNotified();

        $page->refresh();
        $this->assertSame('Welcome home', $page->title, 'Saves fields outside the section too');
        $this->assertSame('First, edited', $page->sections[0]['data']['heading']);
        $this->assertSame('small', $page->sections[1]['data']['design']['padding_top']);
    }

    public function test_section_check_mark_respects_validation(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::SiteAdmin]));
        $page = $this->page();

        $lw = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);
        $first = array_key_first($lw->get('data.sections'));

        $lw->set("data.sections.{$first}.data.heading", '')
            ->callAction(TestAction::make('savePage')->schemaComponent('sections')->arguments(['item' => $first]))
            ->assertHasErrors(["data.sections.{$first}.data.heading"]);

        $this->assertSame('First', $page->fresh()->sections[0]['data']['heading']);
    }

    public function test_check_mark_is_only_on_the_edit_screen(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::SiteAdmin]));

        $this->assertTrue(EditPage::$formActionsAreSticky, 'Save bar stays in view');

        $lw = Livewire::test(EditPage::class, ['record' => $this->page()->getRouteKey()]);
        $lw->assertActionVisible(TestAction::make('savePage')->schemaComponent('sections')->arguments(['item' => array_key_first($lw->get('data.sections'))]));

        Livewire::test(CreatePage::class)
            ->fillForm(['template' => PageTemplate::Sections->value])
            ->assertActionHidden(TestAction::make('savePage')->schemaComponent('sections'));
    }

    // ── Renaming sections (pencil, Site Admins only) ─────────────────────────

    public function test_site_admin_renames_a_section_in_a_dialog_and_it_only_shows_in_the_editor(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::SiteAdmin]));
        $page = Page::create([
            'title' => 'Home', 'status' => PageStatus::Published, 'is_homepage' => true, 'template' => PageTemplate::Sections,
            'sections' => [
                ['type' => 'hero', 'data' => ['heading' => 'Following Jesus,', 'heading_emphasis' => 'Together']],
                ['type' => 'text', 'data' => ['heading' => 'About us']],
            ],
        ]);

        $this->get(PageResource::getUrl('edit', ['record' => $page]))
            ->assertOk()
            ->assertSee('Hero: Following Jesus, Together')
            ->assertDontSee('Section name');            // no field cluttering the form

        $lw = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);
        $about = array_keys($lw->get('data.sections'))[1];
        $rename = TestAction::make('renameSection')->schemaComponent('sections')->arguments(['item' => $about]);

        $lw->assertActionVisible($rename)
            ->callAction($rename, ['admin_label' => '  Intro <b>box</b> '])
            ->assertHasNoActionErrors()
            ->assertSet("data.sections.{$about}.data.admin_label", 'Intro <b>box</b>')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Intro <b>box</b>', $page->fresh()->sections[1]['data']['admin_label']);

        $this->get(PageResource::getUrl('edit', ['record' => $page]))
            ->assertSee('Heading + text: Intro <b>box</b>')        // escaped
            ->assertDontSee('Intro <b>box</b>', false);

        $this->get('/')->assertOk()->assertSee('About us')->assertDontSee('Intro');

        // Clearing the name goes back to the heading.
        $lw->callAction($rename, ['admin_label' => ''])->call('save');
        $this->assertNull($page->fresh()->sections[1]['data']['admin_label']);
    }

    public function test_content_editor_has_no_rename_button_but_keeps_existing_names(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::ContentEditor]));
        $page = $this->page();
        $sections = $page->sections;
        $sections[0]['data']['admin_label'] = 'Named by admin';
        $page->update(['sections' => $sections]);

        $lw = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);
        $first = array_key_first($lw->get('data.sections'));

        $lw->assertActionHidden(TestAction::make('renameSection')->schemaComponent('sections')->arguments(['item' => $first]))
            ->set("data.sections.{$first}.data.heading", 'Edited')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Named by admin', $page->fresh()->sections[0]['data']['admin_label']);
    }

    // ── Cloning cards ────────────────────────────────────────────────────────

    public function test_service_card_can_be_cloned_and_its_icon_removed(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::SiteAdmin]));
        $page = Page::create([
            'title' => 'Home', 'status' => PageStatus::Published, 'is_homepage' => true, 'template' => PageTemplate::Sections,
            'sections' => [['type' => 'services', 'data' => ['heading' => 'Join us', 'cards' => [
                ['icon' => '⛪', 'title' => 'In person', 'details' => [['label' => 'When', 'value' => 'Sundays']]],
            ]]]],
        ]);

        $lw = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);
        $section = array_key_first($lw->get('data.sections'));
        $cardsPath = "sections.{$section}.data.cards";
        $original = array_key_first($lw->get("data.{$cardsPath}"));

        $lw->callAction(TestAction::make('clone')->schemaComponent($cardsPath)->arguments(['item' => $original]))
            ->assertHasNoActionErrors();

        $copy = array_keys($lw->get("data.{$cardsPath}"))[1];
        $lw->set("data.{$cardsPath}.{$copy}.icon", null)
            ->set("data.{$cardsPath}.{$copy}.title", 'Bible class')
            ->call('save')
            ->assertHasNoFormErrors();

        $cards = $page->fresh()->sections[0]['data']['cards'];
        $this->assertCount(2, $cards);
        $this->assertSame('Sundays', $cards[1]['details'][0]['value'], 'The copy keeps the original\'s details');

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, 'cms-feature-icon'), 'Only the original card has an icon');
        $this->assertStringContainsString('Bible class', $html);
    }
}
