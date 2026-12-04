<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Enums\UserRole;
use App\Filament\Pages\ThemeSettings;
use App\Filament\Resources\Pages\PageResource;
use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\Theme;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ThemeAndDesignTest extends TestCase
{
    use RefreshDatabase;

    protected function home(array $sections): Page
    {
        return Page::create([
            'title' => 'Home', 'status' => PageStatus::Published, 'is_homepage' => true,
            'template' => PageTemplate::Sections, 'sections' => $sections,
        ]);
    }

    /** The opening <section …> tag whose class list starts with $class. */
    protected function sectionTag(string $html, string $class): string
    {
        $this->assertMatchesRegularExpression('#<section class="'.$class.'[ "][^>]*>#', $html);
        preg_match('#<section class="'.$class.'[ "][^>]*>#', $html, $m);

        return html_entity_decode($m[0], ENT_QUOTES);
    }

    protected function addExtraColor(string $key, string $name, string $value): void
    {
        $theme = Theme::where('is_active', true)->first();
        $theme->update(['extra_colors' => [['key' => $key, 'name' => $name, 'value' => $value]]]);
    }

    // ── Theme ────────────────────────────────────────────────────────────────

    public function test_active_theme_is_output_as_css_variables_and_changes_apply_at_once(): void
    {
        $this->home([['type' => 'text', 'data' => ['heading' => 'Hi']]]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('<style id="cms-theme">html:root{--cms-color-cream: #faf7f2;--cms-cream: #faf7f2;', $html);
        $this->assertStringContainsString("--cms-serif: 'Lora', Georgia, serif", $html);

        $theme = Theme::where('is_active', true)->first();
        $theme->update([
            'colors' => ['gold' => '#123456'] + $theme->colors,
            'fonts' => ['heading' => 'instrument-sans', 'body' => 'source-sans-3'],
        ]);

        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('--cms-gold: #123456', $html, 'Saving the theme clears its cache');
        $this->assertStringContainsString("--cms-serif: 'Instrument Sans'", $html);
    }

    public function test_invalid_stored_theme_values_never_reach_css(): void
    {
        $theme = Theme::where('is_active', true)->first();
        $theme->update([
            'colors' => ['gold' => 'red;}</style><script>x</script>'] + $theme->colors,
            'extra_colors' => [
                ['key' => 'bad key;}', 'name' => 'Bad key', 'value' => '#000000'],
                ['key' => 'c-ok', 'name' => '<b>Ok</b>', 'value' => 'url(x)'],
            ],
            'fonts' => ['heading' => 'nope'],
        ]);

        $css = Theme::current()->css();
        $this->assertStringContainsString('--cms-gold: #b08d57', $css, 'Falls back to the default');
        $this->assertStringNotContainsString('script', $css);
        $this->assertStringNotContainsString('bad key', $css);
        $this->assertStringNotContainsString('c-ok', $css);
        $this->assertStringContainsString("--cms-serif: 'Lora'", $css);
    }

    public function test_only_site_admins_can_open_the_theme_page(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::ContentEditor]));
        $this->get('/admin/theme')->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => UserRole::SiteAdmin]));
        $this->get('/admin/theme')->assertOk()->assertSee('Extra colours')->assertSee('Heading font');
    }

    public function test_site_admin_saves_colours_extra_colours_and_fonts(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::SiteAdmin]));

        Livewire::test(ThemeSettings::class)
            ->assertFormSet(['colors.gold' => '#b08d57', 'fonts.heading' => 'lora'])
            ->fillForm([
                'colors.gold' => '#aa5500',
                'extra_colors' => [['key' => 'c-sky', 'name' => 'Sky', 'value' => '#87ceeb']],
                'fonts.body' => 'instrument-sans',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $theme = Theme::current();
        $this->assertSame('#aa5500', $theme->palette()['gold']['value']);
        $this->assertSame(['name' => 'Sky', 'value' => '#87ceeb'], $theme->palette()['c-sky']);
        $this->assertSame('instrument-sans', $theme->fonts['body']);
    }

    public function test_theme_page_rejects_bad_colours_and_unknown_fonts(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::SiteAdmin]));

        Livewire::test(ThemeSettings::class)
            ->fillForm(['colors.gold' => 'red; background: url(x)', 'fonts.heading' => 'comic-sans'])
            ->call('save')
            ->assertHasFormErrors(['colors.gold', 'fonts.heading']);

        $this->assertSame('#b08d57', Theme::current()->palette()['gold']['value']);
    }

    // ── Section Design panel ─────────────────────────────────────────────────

    public function test_design_choices_render_as_whitelisted_classes_and_variables(): void
    {
        $this->addExtraColor('c-sky', 'Sky', '#87ceeb');
        $this->home([
            ['type' => 'text', 'data' => ['heading' => 'Designed', 'anchor' => 'about', 'design' => [
                'background' => 'c-sky', 'text_color' => 'body', 'heading_color' => 'gold-dark',
                'heading_font' => 'instrument-sans', 'body_font' => 'lora',
                'padding_top' => 'none', 'padding_bottom' => 'large', 'padding_sides' => 'small',
                'margin_top' => 'medium', 'margin_bottom' => 'xlarge',
                'width' => 'wide', 'box' => 'stone', 'align' => 'left',
            ]]],
            ['type' => 'call_to_action', 'data' => ['heading' => 'Default', 'style' => 'dark']],
            ['type' => 'services', 'data' => ['heading' => 'No box', 'cards' => [], 'design' => ['box' => 'none', 'width' => 'full']]],
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $tag = $this->sectionTag($html, 'cms-text');
        $this->assertStringContainsString('class="cms-text has-text-color has-heading-color has-width has-box align-left"', $tag);
        $this->assertStringContainsString('id="about"', $tag);
        foreach ([
            'background-color: var(--cms-color-c-sky)',
            '--cms-section-text: var(--cms-color-body)',
            '--cms-section-heading: var(--cms-color-gold-dark)',
            "--cms-serif: 'Instrument Sans'",
            "--cms-sans: 'Lora'",
            '--cms-space-above: var(--cms-space-none)',
            '--cms-space-below: var(--cms-space-large)',
            '--cms-space-sides: var(--cms-space-small)',
            'margin-top: var(--cms-space-medium)',
            'margin-bottom: var(--cms-space-xlarge)',
            '--cms-content-width: 1200px',
            '--cms-box-bg: var(--cms-color-stone)',
        ] as $expected) {
            $this->assertStringContainsString($expected, $tag);
        }

        // No choices: the section's standard look, with no style attribute at all.
        $this->assertSame('<section class="cms-cta is-dark">', $this->sectionTag($html, 'cms-cta'));

        $tag = $this->sectionTag($html, 'cms-services');
        $this->assertStringContainsString('class="cms-services has-width no-box"', $tag);
        $this->assertStringContainsString('--cms-content-width: none', $tag);
    }

    public function test_tampered_or_removed_design_values_are_ignored_never_echoed(): void
    {
        $this->home([
            ['type' => 'features', 'data' => ['heading' => 'Bad', 'items' => [], 'anchor' => '"><x', 'design' => [
                'background' => 'red;}</style>', 'text_color' => 'c-removed', 'heading_font' => "x'; color: red",
                'padding_top' => '"><script>', 'margin_top' => '10px', 'width' => 'huge', 'box' => 'javascript:', 'align' => 'right',
                'background_image_id' => 999,
            ]]],
        ]);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('<section class="cms-features" id="&quot;&gt;&lt;x">', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringNotContainsString('red;}', $html);
        $this->assertStringNotContainsString('10px', $html);
    }

    public function test_background_image_comes_from_the_media_library_with_an_overlay(): void
    {
        Storage::fake('public');
        $asset = MediaAsset::create(['title' => 'Field']);
        $asset->addMedia(UploadedFile::fake()->image('field.png'))->toMediaCollection('file', 'public');

        $this->home([['type' => 'text', 'data' => ['heading' => 'Bg', 'design' => [
            'background_image_id' => $asset->id, 'background_overlay' => 'strong',
        ]]]]);

        $tag = $this->sectionTag($this->get('/')->getContent(), 'cms-text');
        $this->assertStringContainsString('has-bg-image', $tag);
        $this->assertStringContainsString('linear-gradient(rgba(0, 0, 0, 0.65), rgba(0, 0, 0, 0.65)), url(', $tag);
        $this->assertStringContainsString('field.png', $tag);

        // The image is in use, so the Media Library won't delete it.
        $this->assertSame([$asset->id], MediaAsset::idsIn(Page::first()->sections));
    }

    public function test_content_editor_sees_the_design_panel_with_theme_colours(): void
    {
        $this->addExtraColor('c-sky', 'Sky blue', '#87ceeb');
        $this->actingAs(User::factory()->create(['role' => UserRole::ContentEditor]));
        $page = Page::create(['title' => 'Draft', 'status' => PageStatus::Draft, 'template' => PageTemplate::Sections, 'sections' => [
            ['type' => 'text', 'data' => ['heading' => 'Hi', 'design' => ['background' => 'c-sky']]],
        ]]);

        $this->get(PageResource::getUrl('edit', ['record' => $page]))
            ->assertOk()
            ->assertSee('Design')
            ->assertSee('Padding top')
            ->assertSee('Sky blue');
    }

    public function test_migration_moves_space_above_and_below_into_design_padding(): void
    {
        $page = $this->home([
            ['type' => 'text', 'data' => ['heading' => 'A', 'space_above' => 'none', 'space_below' => 'large']],
            ['type' => 'features', 'data' => ['heading' => 'B', 'items' => [], 'space_above' => null]],
        ]);

        $migration = require database_path('migrations/2026_12_04_100001_move_section_spacing_into_design.php');
        $migration->up();

        [$a, $b] = array_column($page->fresh()->sections, 'data');
        $this->assertSame(['padding_top' => 'none', 'padding_bottom' => 'large'], $a['design']);
        $this->assertArrayNotHasKey('space_above', $a);
        $this->assertArrayNotHasKey('space_above', $b);
        $this->assertArrayNotHasKey('design', $b);

        $migration->down();
        $this->assertSame('large', $page->fresh()->sections[0]['data']['space_below']);
    }
}
