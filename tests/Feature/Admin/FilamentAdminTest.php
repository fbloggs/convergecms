<?php

namespace Tests\Feature\Admin;

use App\Enums\MenuItemType;
use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Enums\UserRole;
use App\Filament\Resources\Menus\MenuResource;
use App\Filament\Resources\Menus\Pages\EditMenu;
use App\Filament\Resources\Menus\RelationManagers\AllItemsRelationManager;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Filament\Resources\Redirects\Pages\ManageRedirects;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\Menu;
use App\Models\Page;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class FilamentAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function admin(): User
    {
        return User::factory()->create(['role' => UserRole::SiteAdmin]);
    }

    protected function editor(): User
    {
        return User::factory()->create(['role' => UserRole::ContentEditor]);
    }

    protected function doc(string $text): array
    {
        return ['type' => 'doc', 'content' => [
            ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => $text]]],
        ]];
    }

    public static function adminUrls(): array
    {
        return [
            ['/admin'], ['/admin/pages'], ['/admin/pages/create'], ['/admin/menus'],
            ['/admin/menus/create'], ['/admin/components'], ['/admin/components/create'], ['/admin/redirects'], ['/admin/users'], ['/admin/users/create'],
        ];
    }

    #[DataProvider('adminUrls')]
    public function test_site_admin_can_open_every_admin_screen(string $url): void
    {
        $this->actingAs($this->admin())->get($url)->assertOk();
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/admin/pages')->assertRedirect('/admin/login');
    }

    public function test_content_editor_can_manage_pages_but_not_users(): void
    {
        $this->actingAs($this->editor());

        $this->get('/admin/pages')->assertOk();
        $this->get('/admin/users')->assertForbidden();
    }

    public function test_edit_screens_open_for_existing_records(): void
    {
        $this->actingAs($this->admin());
        $page = Page::create(['title' => 'About', 'status' => PageStatus::Draft, 'content' => $this->doc('Hi')]);
        $menu = Menu::create(['name' => 'Primary', 'handle' => 'primary']);

        // Pages are addressed by slug (Page::getRouteKeyName), so use Filament's own URL.
        $this->get(PageResource::getUrl('edit', ['record' => $page]))->assertOk()->assertSee('About');
        // The items relation manager is lazy-loaded, so only the menu itself is in the initial HTML.
        $this->get(MenuResource::getUrl('edit', ['record' => $menu]))->assertOk()->assertSee('Edit Primary');
    }

    public function test_admin_creates_published_homepage_with_rich_content_and_it_renders(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Welcome',
                'status' => PageStatus::Published->value,
                'template' => 'default',
                'is_homepage' => true,
                'content' => $this->doc('Following Jesus, together.'),
                'schema_markup' => '{"@type": "Church"}',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $page = Page::firstWhere('title', 'Welcome');
        $this->assertSame('welcome', $page->slug, 'Slug should be generated from the title');
        $this->assertSame('doc', $page->content['type'], 'Content should be stored as TipTap JSON');
        $this->assertSame(['@type' => 'Church'], $page->schema_markup);
        $this->assertSame(auth()->id(), $page->created_by);

        $this->get('/')->assertOk()->assertSee('Following Jesus, together.');
    }

    public function test_frontend_sanitizes_rich_content(): void
    {
        Page::create([
            'title' => 'Home',
            'status' => PageStatus::Published,
            'is_homepage' => true,
            'content' => ['type' => 'doc', 'content' => [
                ['type' => 'paragraph', 'content' => [[
                    'type' => 'text',
                    'text' => 'click',
                    'marks' => [['type' => 'link', 'attrs' => ['href' => 'javascript:alert(1)']]],
                ]]],
            ]],
        ]);

        $this->get('/')->assertOk()->assertSee('click')->assertDontSee('javascript:alert', false);
    }

    public function test_content_editor_cannot_publish(): void
    {
        $this->actingAs($this->editor());

        Livewire::test(CreatePage::class)
            ->fillForm(['title' => 'Sneaky', 'status' => PageStatus::Published->value, 'template' => 'default'])
            ->call('create')
            ->assertHasFormErrors(['status']);

        $this->assertDatabaseMissing('pages', ['title' => 'Sneaky']);
    }

    public function test_content_editor_can_edit_a_published_page_and_it_stays_published(): void
    {
        $page = Page::create(['title' => 'Home', 'status' => PageStatus::Published, 'is_homepage' => true, 'published_at' => now()->subDay()]);
        $editor = $this->editor();
        $this->actingAs($editor);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->assertFormFieldDisabled('status')
            ->fillForm(['title' => 'Welcome Home'])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();
        $this->assertSame('Welcome Home', $page->title);
        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertTrue($page->is_homepage);
        $this->assertSame($editor->id, $page->updated_by);
    }

    public function test_content_editor_cannot_unpublish_a_page(): void
    {
        $page = Page::create(['title' => 'Home', 'status' => PageStatus::Published]);
        $this->actingAs($this->editor());

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['status' => PageStatus::Draft->value])
            ->call('save');

        $this->assertSame(PageStatus::Published, $page->refresh()->status);
    }

    public function test_content_editor_can_create_and_edit_drafts(): void
    {
        $this->actingAs($this->editor());

        Livewire::test(CreatePage::class)
            ->fillForm(['title' => 'Bible Class', 'status' => PageStatus::Draft->value, 'template' => 'default'])
            ->call('create')
            ->assertHasNoFormErrors();

        $page = Page::where('title', 'Bible Class')->firstOrFail();

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->assertFormFieldEnabled('status')
            ->fillForm(['title' => 'Bible Class Notes'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Bible Class Notes', $page->refresh()->title);
        $this->assertSame(PageStatus::Draft, $page->status);
    }

    public function test_model_blocks_content_editor_from_publishing_directly(): void
    {
        $this->actingAs($this->editor());
        $page = Page::create(['title' => 'Events', 'status' => PageStatus::Draft]);

        $this->expectException(AuthorizationException::class);
        $page->update(['status' => PageStatus::Published]);
    }

    public function test_admin_publish_and_unpublish_table_actions(): void
    {
        $this->actingAs($this->admin());
        $page = Page::create(['title' => 'Events', 'status' => PageStatus::Draft]);

        Livewire::test(ListPages::class)->callAction(TestAction::make('publish')->table($page));
        $page->refresh();
        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertNotNull($page->published_at);

        Livewire::test(ListPages::class)->callAction(TestAction::make('unpublish')->table($page));
        $this->assertSame(PageStatus::Draft, $page->refresh()->status);
    }

    public function test_publish_action_hidden_from_content_editor(): void
    {
        $this->actingAs($this->editor());
        $page = Page::create(['title' => 'Events', 'status' => PageStatus::Draft]);

        Livewire::test(ListPages::class)->assertActionHidden(TestAction::make('publish')->table($page));
    }

    public function test_editing_a_page_keeps_slug_and_records_editor(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $page = Page::create(['title' => 'About', 'status' => PageStatus::Draft]);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['title' => 'About Us'])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();
        $this->assertSame('About Us', $page->title);
        $this->assertSame('about', $page->slug);
        $this->assertSame($admin->id, $page->updated_by);
    }

    public function test_menu_items_are_added_through_the_menu_with_page_or_url(): void
    {
        $this->actingAs($this->admin());
        $menu = Menu::create(['name' => 'Primary', 'handle' => 'primary']);
        $page = Page::create(['title' => 'About', 'status' => PageStatus::Published]);

        $rm = fn () => Livewire::test(AllItemsRelationManager::class, ['ownerRecord' => $menu, 'pageClass' => EditMenu::class]);

        $rm()->callAction(TestAction::make(CreateAction::class)->table(), [
            'title' => 'About Us', 'type' => MenuItemType::Page->value, 'page_id' => $page->id, 'target' => '_self',
        ])->assertHasNoFormErrors();

        $rm()->callAction(TestAction::make(CreateAction::class)->table(), [
            'title' => 'Tidings', 'type' => MenuItemType::Url->value, 'url' => 'https://tidings.org', 'target' => '_blank',
        ])->assertHasNoFormErrors();

        $items = $menu->allItems()->get();
        $this->assertSame(['About Us', 'Tidings'], $items->pluck('title')->all());
        $this->assertSame('/about', $items[0]->resolvedUrl());
        $this->assertSame('https://tidings.org', $items[1]->resolvedUrl());
        $this->assertSame(1, $items[1]->sort_order - $items[0]->sort_order, 'New items go to the end');
    }

    public function test_redirect_from_path_must_start_with_slash(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(ManageRedirects::class)
            ->callAction(CreateAction::class, ['from_path' => 'old-page', 'to_path' => '/new', 'type' => 301])
            ->assertHasFormErrors(['from_path']);

        Livewire::test(ManageRedirects::class)
            ->callAction(CreateAction::class, ['from_path' => '/old-page', 'to_path' => '/new', 'type' => 301, 'is_active' => true])
            ->assertHasNoFormErrors();

        $this->get('/old-page')->assertRedirect('/new');
    }

    public function test_user_password_is_hashed_and_blank_password_keeps_existing(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Ed', 'email' => 'ed@example.com', 'role' => UserRole::ContentEditor->value, 'password' => 'correct-horse-battery'])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::firstWhere('email', 'ed@example.com');
        $this->assertTrue(Hash::check('correct-horse-battery', $user->password));

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm(['name' => 'Edward', 'password' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $user->refresh();
        $this->assertSame('Edward', $user->name);
        $this->assertTrue(Hash::check('correct-horse-battery', $user->password));
    }

    public function test_content_editor_edits_self_via_profile_not_user_admin(): void
    {
        $editor = $this->editor();
        $this->actingAs($editor);

        // The Users section (and therefore the role field) is admin-only.
        $this->get(UserResource::getUrl('edit', ['record' => $editor]))->assertForbidden();

        // Editors manage their own name/email/password on the profile page, which has no role field.
        $this->get('/admin/profile')->assertOk()->assertDontSee('Site Admin');
        $this->assertSame(UserRole::ContentEditor, $editor->refresh()->role);
    }

    public function test_page_settings_sit_in_a_card_above_full_width_content(): void
    {
        $this->actingAs($this->admin());
        $page = Page::create(['title' => 'About us', 'slug' => 'about', 'status' => PageStatus::Published, 'template' => PageTemplate::Sections]);

        // Edit: the card shows a one-line summary, and the page uses the full width.
        $this->get(PageResource::getUrl('edit', ['record' => $page]))
            ->assertOk()
            ->assertSee('Page settings')
            ->assertSee('Published · Sections (page builder) · /about')
            ->assertSee('Page sections')
            ->assertSee('fi-width-full', false);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm(['title' => 'About'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame('About', $page->refresh()->title);

        // Create: the card is open, since the title and template come first.
        $this->get(PageResource::getUrl('create'))->assertOk()->assertSee('Page settings');
    }
}
