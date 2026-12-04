<?php

namespace Tests\Feature;

use App\Enums\MenuItemType;
use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Enums\UserRole;
use App\Filament\Resources\Pages\PageResource;
use App\Models\MediaAsset;
use App\Models\Menu;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SectionsAndImportTest extends TestCase
{
    use RefreshDatabase;

    protected string $capture;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
    }

    protected function tearDown(): void
    {
        if (isset($this->capture)) {
            File::deleteDirectory($this->capture);
        }

        parent::tearDown();
    }

    // ── Sections template ────────────────────────────────────────────────────

    protected function libraryImage(string $title, ?string $alt = null): MediaAsset
    {
        $asset = MediaAsset::create(['title' => $title, 'alt_text' => $alt]);
        $asset->addMedia(UploadedFile::fake()->image(strtolower($title).'.png'))->toMediaCollection('file', 'public');

        return $asset;
    }

    public function test_sections_template_renders_every_section_type(): void
    {
        $bg = $this->libraryImage('Hero');
        $people = $this->libraryImage('People', alt: 'Library alt text');

        Page::create([
            'title' => 'Home',
            'status' => PageStatus::Published,
            'is_homepage' => true,
            'template' => PageTemplate::Sections,
            'sections' => [
                ['type' => 'hero', 'data' => [
                    'background_image_id' => $bg->id, 'eyebrow' => 'Portland, Oregon',
                    'heading' => 'Following Jesus,', 'heading_emphasis' => 'Together',
                    'text' => 'A small community.', 'button_label' => 'Come Visit Us', 'button_url' => '#visit',
                ]],
                ['type' => 'text', 'data' => ['heading' => 'You’re welcome here.', 'body' => '<p>We are <em>Christadelphians</em>.</p>', 'divider' => true]],
                ['type' => 'features', 'data' => ['items' => [
                    ['icon' => '📖', 'title' => 'We learn', 'text' => 'Questions are welcome.'],
                    ['icon' => '🤝', 'title' => 'We belong', 'text' => 'Same people.'],
                ]]],
                ['type' => 'image_text', 'data' => [
                    'image_id' => $people->id, 'image_alt' => 'Community gathering', 'image_position' => 'right',
                    'heading' => 'Who are we?', 'body' => '<p>Since the 1860s.</p>', 'link_label' => 'Learn more', 'link_url' => '/about',
                ]],
                ['type' => 'call_to_action', 'data' => [
                    'style' => 'dark', 'heading' => 'Come and see.', 'body' => '<p>Just show up.</p>',
                    'details' => '<p><strong>Sunday mornings</strong> — 10:00 AM</p>', 'anchor' => 'visit',
                    'button_label' => 'Get in Touch', 'button_url' => '/contact',
                ]],
                ['type' => 'call_to_action', 'data' => ['style' => 'light', 'heading' => 'Still have questions?', 'divider' => false]],
                ['type' => 'no_such_type', 'data' => []],
            ],
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Following Jesus,')
            ->assertSee('<em>Together</em>', false)
            ->assertSee($bg->url(), false)
            ->assertSee($people->url(), false)
            ->assertSee('<em>Christadelphians</em>', false)
            ->assertSee('We learn')
            ->assertSee('We belong')
            ->assertSee('alt="Community gathering"', false)
            ->assertSee('is-image-right', false)
            ->assertSee('Learn more →')
            ->assertSee('id="visit"', false)
            ->assertSee('<strong>Sunday mornings</strong>', false)
            ->assertSee('cms-cta is-light', false)
            ->assertSee('href="#visit"', false);
    }

    public function test_services_section_renders_cards(): void
    {
        Page::create([
            'title' => 'Home', 'status' => PageStatus::Published, 'is_homepage' => true, 'template' => PageTemplate::Sections,
            'sections' => [['type' => 'services', 'data' => [
                'eyebrow' => 'Sunday Services', 'heading' => 'Join us this Sunday', 'anchor' => 'services',
                'intro' => '<p>Every Sunday at <strong>10:00 AM</strong>.</p>',
                'cards' => [
                    ['icon' => '⛪', 'title' => 'In person', 'details' => [
                        ['label' => 'Where', 'value' => "8928 SW Murray Blvd\nBeaverton, Oregon <b>"],
                    ], 'button_label' => 'Get Directions', 'button_url' => 'https://maps.example.com/x'],
                    ['title' => 'Online', 'button_label' => 'Contact', 'button_url' => '/contact', 'note' => 'Meeting ID: 123'],
                ],
            ]]],
        ]);

        $html = $this->get('/')
            ->assertOk()
            ->assertSee('id="services"', false)
            ->assertSee('Join us this Sunday')
            ->assertSee('<strong>10:00 AM</strong>', false)
            ->assertSee('8928 SW Murray Blvd<br />', false)
            ->assertSee('Beaverton, Oregon &lt;b&gt;', false)
            ->assertSee('Meeting ID: 123')
            ->getContent();

        // External links open in a new tab; internal ones don't.
        $this->assertMatchesRegularExpression('#href="https://maps\.example\.com/x"\s+target="_blank" rel="noopener"#', $html);
        $this->assertDoesNotMatchRegularExpression('#href="/contact"\s+target#', $html);
    }

    public function test_section_spacing_choices_set_css_variables(): void
    {
        Page::create([
            'title' => 'Home', 'status' => PageStatus::Published, 'is_homepage' => true, 'template' => PageTemplate::Sections,
            'sections' => [
                ['type' => 'text', 'data' => ['heading' => 'Spaced', 'space_above' => 'none', 'space_below' => 'large']],
                ['type' => 'call_to_action', 'data' => ['heading' => 'Default', 'style' => 'dark']],
                // Unknown values (e.g. tampered form data) are ignored, never echoed.
                ['type' => 'features', 'data' => ['heading' => 'Bad', 'items' => [], 'space_above' => '"><script>']],
            ],
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<section class="cms-text"\s+style="--cms-space-above: 0;--cms-space-below: 6rem;">#', $html);
        $this->assertMatchesRegularExpression('#<section class="cms-cta is-dark"\s*>#', $html);
        $this->assertMatchesRegularExpression('#<section class="cms-features"\s*>#', $html);
        $this->assertStringNotContainsString('"><script>', $html);
    }

    public function test_section_rich_text_is_sanitized(): void
    {
        Page::create([
            'title' => 'Home', 'status' => PageStatus::Published, 'is_homepage' => true, 'template' => PageTemplate::Sections,
            'sections' => [['type' => 'text', 'data' => [
                'heading' => 'Hi', 'body' => '<p>ok</p><script>alert(1)</script><p><a href="javascript:alert(2)">x</a></p>',
            ]]],
        ]);

        $this->get('/')->assertOk()->assertSee('ok')->assertDontSee('<script>alert(1)', false)->assertDontSee('javascript:alert', false);
    }

    public function test_admin_can_open_a_sections_page_for_editing(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::SiteAdmin]));
        $page = Page::create(['title' => 'Welcome', 'status' => PageStatus::Draft, 'template' => PageTemplate::Sections, 'sections' => [
            ['type' => 'hero', 'data' => ['heading' => 'Following Jesus,', 'heading_emphasis' => 'Together']],
            ['type' => 'services', 'data' => ['heading' => 'Join us this Sunday', 'intro' => '<p>Hi</p>', 'cards' => [
                ['title' => 'In person', 'details' => [['label' => 'When', 'value' => 'Sundays']]],
            ]]],
        ]]);

        $this->get(PageResource::getUrl('edit', ['record' => $page]))
            ->assertOk()
            ->assertSee('Page sections')
            ->assertSee('Service times: Join us this Sunday');
    }

    // ── Import command ───────────────────────────────────────────────────────

    public function test_portland_import_builds_homepage_pages_and_menu_and_is_rerunnable(): void
    {
        $path = $this->makeCapture();

        $this->artisan('cms:import-portland', ['--path' => $path])->assertSuccessful();
        $this->artisan('cms:import-portland', ['--path' => $path])->assertSuccessful();

        $this->assertSame(3, Page::count(), 'Re-running must update, not duplicate');

        // Homepage → sections
        $home = Page::firstWhere('slug', 'welcome');
        $this->assertTrue($home->is_homepage);
        $this->assertSame(PageTemplate::Sections, $home->template);
        $this->assertSame(['hero', 'text', 'features', 'image_text', 'call_to_action', 'call_to_action'], array_column($home->sections, 'type'));

        [$hero, $text, $features, $about, $visit, $cta] = array_column($home->sections, 'data');
        $this->assertSame('Following Jesus,', $hero['heading']);
        $this->assertSame('Together', $hero['heading_emphasis']);
        $this->assertSame('#visit', $hero['button_url']);
        $heroImage = MediaAsset::find($hero['background_image_id']);
        $aboutImage = MediaAsset::find($about['image_id']);
        Storage::disk('public')->assertExists($heroImage->file()->getPathRelativeToRoot());
        Storage::disk('public')->assertExists($aboutImage->file()->getPathRelativeToRoot());
        $this->assertSame('Community gathering', $aboutImage->alt_text);
        $this->assertSame(2, MediaAsset::count(), 'Re-running must reuse library images, not duplicate them');
        $this->assertStringContainsString('<em>Christadelphian</em>', $text['body']);
        $this->assertSame(['We gather', 'We learn'], array_column($features['items'], 'title'));
        $this->assertSame('/about', $about['link_url'], 'Dead /beliefs link is pointed at /about');
        $this->assertSame('visit', $visit['anchor']);
        $this->assertStringContainsString('<strong>Sunday mornings</strong>', $visit['details']);
        $this->assertSame('light', $cta['style']);

        // Content page → TipTap JSON, duplicate title heading dropped, old-site links made local
        $websites = Page::firstWhere('slug', 'resources');
        $json = json_encode($websites->content);
        $this->assertStringNotContainsString('"Websites"', $json, 'Leading heading repeating the title is removed');
        $this->assertStringContainsString('http:\/\/www.tidings.org\/', $json);
        $this->assertStringContainsString('"href":"\/about"', $json);

        // Menu
        $menu = Menu::firstWhere('handle', 'primary');
        $items = $menu->items()->get();
        $this->assertSame(['Welcome', 'Resources'], $items->pluck('title')->all());
        $this->assertSame('/', $items[0]->resolvedUrl());
        $this->assertSame(MenuItemType::Url, $items[1]->type, 'Menu items with no imported page fall back to a URL');
        $this->assertSame(['Websites'], $items[1]->children->pluck('title')->all());
        $this->assertSame('/resources', $items[1]->children[0]->resolvedUrl());
        $this->assertSame(3, $menu->allItems()->count(), 'Menu is rebuilt, not appended to');

        $this->get('/')->assertOk()->assertSee('You’re welcome here.');
        $this->get('/resources')->assertOk()->assertSee('Christadelphian Tidings');
    }

    public function test_import_fails_cleanly_without_a_capture(): void
    {
        $this->artisan('cms:import-portland', ['--path' => '/nonexistent'])->assertFailed();
    }

    /** A minimal capture folder with the same shape as the real one. */
    protected function makeCapture(): string
    {
        $this->capture = $dir = sys_get_temp_dir().'/portland-capture-'.uniqid();
        File::makeDirectory("{$dir}/pages", recursive: true);
        File::makeDirectory("{$dir}/assets");
        File::makeDirectory("{$dir}/media/2026/05", recursive: true);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');
        File::put("{$dir}/media/2026/05/hero.png", $png);
        File::put("{$dir}/media/2026/05/people.png", $png);

        File::put("{$dir}/assets/custom.css", ".hero-bg { background-image: url('wp-content/uploads/2026/05/hero.png'); }");

        File::put("{$dir}/pages/welcome.html", <<<'HTML'
            <section class="hero"><div class="hero-bg"></div><div class="hero-content">
            <p class="hero-eyebrow">Portland, Oregon</p><h1>Following Jesus,<br /><em>Together</em></h1>
            <p class="hero-sub">A small community.</p><p><a class="btn" href="#visit">Come Visit Us</a></p></div></section>
            <section class="welcome"><div class="welcome-inner"><h2>You&#8217;re welcome here.</h2><div class="divider"></div>
            <p>The word <em>Christadelphian</em> means brothers.</p></div></section>
            <section class="pillars"><div class="pillars-inner">
            <div class="pillar"><span class="pillar-icon">🕊</span><h3>We gather</h3><p>Bread and wine.</p></div>
            <div class="pillar"><span class="pillar-icon">📖</span><h3>We learn</h3><p>Scripture.</p></div>
            </div></section>
            <section class="about"><div class="about-inner"><div class="about-image">
            <img src="wp-content/uploads/2026/05/people.png" alt="Community gathering"></div>
            <div class="about-text"><h2>Who are we?</h2><p>Since the 1860s.</p>
            <p><a class="about-link" href="/beliefs">Learn more about what we believe →</a></p></div></div></section>
            <section id="visit" class="visit"><div class="visit-inner"><h2>Come and see.</h2><p>Just show up.</p>
            <div class="visit-details"><strong>Sunday mornings</strong> — 10:00 AM<br /><strong>Address:</strong> Portland</div>
            <p><a class="btn" href="/contact">Get in Touch</a></p></div></section>
            <section class="footer-cta"><h2>Still have questions?</h2><p>We&#8217;d love to hear from you.</p>
            <p><a class="btn btn-dark" href="/contact">Contact Us</a></p></section>
            HTML);

        File::put("{$dir}/pages/resources.html", '<h1 class="wp-block-heading">Websites</h1>'
            .'<ul class="wp-block-list"><li><a href="http://www.tidings.org/">Christadelphian Tidings</a></li>'
            .'<li><a href="http://portlandchristadelphians.org/about/">About us</a></li></ul>');
        File::put("{$dir}/pages/contact.html", '<div class="wp-block-contact-form-7-contact-form-selector"><form><input name="x"></form></div>');

        $page = fn ($id, $slug, $title, $path, $front = false) => [
            'wp_id' => $id, 'slug' => $slug, 'title' => $title, 'url_path' => $path, 'is_front_page' => $front,
            'excerpt' => '', 'files' => ['html' => "pages/{$slug}.html"],
        ];

        File::put("{$dir}/site.json", json_encode(['pages' => [
            $page(1, 'resources', 'Websites', '/resources/'),
            $page(2, 'welcome', 'Welcome', '/', true),
            $page(3, 'contact', 'Contact us', '/contact/'),
        ]]));

        File::put("{$dir}/menu.json", json_encode([
            ['label' => 'Welcome', 'url' => 'http://portlandchristadelphians.org/', 'path' => '/', 'order' => 0, 'children' => []],
            ['label' => 'Resources', 'url' => 'http://portlandchristadelphians.org/resources-2/', 'path' => '/resources-2/', 'order' => 1, 'children' => [
                ['label' => 'Websites', 'url' => 'http://portlandchristadelphians.org/resources/', 'path' => '/resources/', 'order' => 0, 'children' => []],
            ]],
        ]));

        return $dir;
    }
}
