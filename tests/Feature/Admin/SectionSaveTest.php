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

    // ── Section names in the editor ──────────────────────────────────────────

    public function test_section_name_labels_the_section_in_the_editor_only(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::SiteAdmin]));
        $page = Page::create([
            'title' => 'Home', 'status' => PageStatus::Published, 'is_homepage' => true, 'template' => PageTemplate::Sections,
            'sections' => [
                ['type' => 'hero', 'data' => ['heading' => 'Following Jesus,', 'heading_emphasis' => 'Together']],
                ['type' => 'text', 'data' => ['heading' => 'About us', 'admin_label' => 'Intro <b>box</b>']],
                ['type' => 'features', 'data' => ['items' => []]],
            ],
        ]);

        $this->get(PageResource::getUrl('edit', ['record' => $page]))
            ->assertOk()
            ->assertSee('Hero: Following Jesus, Together')     // no name: the heading
            ->assertSee('Heading + text: Intro <b>box</b>')     // name wins, escaped
            ->assertDontSee('Intro <b>box</b>', false)
            ->assertSee('Feature boxes')
            ->assertSee('Section name (admin only)');

        $this->get('/')->assertOk()->assertSee('About us')->assertDontSee('Intro');
    }
}
