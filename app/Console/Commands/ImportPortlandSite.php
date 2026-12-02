<?php

namespace App\Console\Commands;

use App\Enums\MenuItemType;
use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use DOMDocument;
use DOMElement;
use DOMXPath;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Imports the captured portlandchristadelphians.org frontend
 * (storage/app/import/portland-christadelphians, see its README) into the CMS.
 *
 * Safe to re-run: pages are matched by slug and updated, the primary menu is rebuilt.
 */
class ImportPortlandSite extends Command
{
    protected $signature = 'cms:import-portland
        {--path= : Capture folder (default: storage/app/import/portland-christadelphians)}
        {--draft : Import pages as drafts instead of published}';

    protected $description = 'Import the captured Portland Christadelphians WordPress site (pages, homepage sections, images, primary menu)';

    protected const OLD_HOST = '#^https?://(www\.)?portlandchristadelphians\.org#i';

    /** Dead links on the source site and where they should point instead. */
    protected const LINK_FIXES = ['/beliefs' => '/about'];

    /** Intro for the contact form, in the source site's own words (its homepage "Still have questions?" band). */
    protected const CONTACT_INTRO = '<p>We’d love to hear from you. Send us a message and someone will get back to you personally — no automated responses, no pressure.</p>';

    protected string $path;

    /** @var array<string, string> captured "media/..." path => public disk path */
    protected array $images = [];

    public function handle(): int
    {
        $this->path = rtrim($this->option('path') ?: storage_path('app/import/portland-christadelphians'), '/');

        if (! is_file("{$this->path}/site.json")) {
            $this->error("No capture found at {$this->path} (missing site.json).");

            return self::FAILURE;
        }

        $site = $this->json('site.json');
        $status = $this->option('draft') ? PageStatus::Draft : PageStatus::Published;

        DB::transaction(function () use ($site, $status) {
            $pagesByPath = [];

            foreach ($site['pages'] as $order => $entry) {
                $page = $entry['is_front_page']
                    ? $this->importHomepage($entry, $status)
                    : $this->importContentPage($entry, $status, $order);

                $pagesByPath[$entry['url_path']] = $page;
                $this->line(sprintf('  %-8s /%-18s %s', $page->wasRecentlyCreated ? 'created' : 'updated', $page->is_homepage ? '' : $page->slug, $page->title));
            }

            $this->importMenu($pagesByPath);
        });

        $this->newLine();
        $this->info('Portland import complete.');

        return self::SUCCESS;
    }

    // ── Homepage ─────────────────────────────────────────────────────────────

    protected function importHomepage(array $entry, PageStatus $status): Page
    {
        $html = file_get_contents("{$this->path}/{$entry['files']['html']}");
        $css = file_get_contents("{$this->path}/assets/custom.css");

        Page::where('is_homepage', true)->where('slug', '!=', $entry['slug'])->update(['is_homepage' => false]);

        return $this->savePage($entry['slug'], [
            'title'            => $entry['title'],
            'template'         => PageTemplate::Sections,
            'status'           => $status,
            'is_homepage'      => true,
            'sort_order'       => 0,
            'content'          => null,
            'sections'         => $this->homepageSections($html, $css),
            'meta_description' => 'A small community in Portland, Oregon gathering every Sunday to remember Christ, encourage one another, and find our way forward.',
        ], $status);
    }

    /**
     * Turns the hand-built WordPress homepage into page-builder sections.
     * Relies on the class names used in the captured HTML (hero, welcome, pillars, about, visit, footer-cta).
     */
    protected function homepageSections(string $html, string $css): array
    {
        $x = $this->xpath($html);
        $one = fn (string $q, ?DOMElement $ctx = null) => $x->query($q, $ctx)->item(0);
        $text = fn (?DOMElement $el) => $el ? trim(preg_replace('/\s+/u', ' ', $el->textContent)) : null;
        $paragraphs = fn (DOMElement $ctx) => collect(iterator_to_array($x->query('./p[not(a)]', $ctx)))
            ->map(fn (DOMElement $p) => $this->innerHtml($p))
            ->filter()
            ->map(fn ($h) => "<p>{$h}</p>")
            ->implode('');

        $sections = [];

        // Hero — background image lives in the custom CSS, not the HTML.
        $hero = $one('//section[contains(@class,"hero")]');
        $h1 = $one('.//h1', $hero);
        $emphasis = $one('.//em', $h1);
        $btn = $one('.//a[contains(@class,"btn")]', $hero);
        preg_match('/\.hero-bg\s*\{[^}]*url\([\'"]?([^\'")]+)/s', $css, $bg);
        $sections[] = $this->section('hero', [
            'background_image' => isset($bg[1]) ? $this->image($bg[1]) : null,
            'eyebrow'          => $text($one('.//*[contains(@class,"hero-eyebrow")]', $hero)),
            'heading'          => trim(str_replace($emphasis?->textContent ?? '', '', $h1->textContent)),
            'heading_emphasis' => $text($emphasis),
            'text'             => $text($one('.//*[contains(@class,"hero-sub")]', $hero)),
            'button_label'     => $text($btn),
            'button_url'       => $this->link($btn?->getAttribute('href')),
            'anchor'           => null,
        ]);

        // "You're welcome here."
        $welcome = $one('//section[contains(@class,"welcome")]//div[contains(@class,"welcome-inner")]');
        $sections[] = $this->section('text', [
            'heading' => $text($one('.//h2', $welcome)),
            'body'    => $paragraphs($welcome),
            'divider' => true,
            'anchor'  => null,
        ]);

        // Three pillar boxes.
        $sections[] = $this->section('features', [
            'heading' => null,
            'items'   => collect(iterator_to_array($x->query('//div[contains(@class,"pillar")][not(contains(@class,"pillars"))]')))
                ->map(fn (DOMElement $p) => [
                    'icon'  => $text($one('.//*[contains(@class,"pillar-icon")]', $p)),
                    'title' => $text($one('.//h3', $p)),
                    'text'  => $text($one('.//p[not(span)]', $p)),
                ])
                ->values()
                ->all(),
            'anchor'  => null,
        ]);

        // "Who are we?" — image + text.
        $about = $one('//section[contains(@class,"about")]');
        $img = $one('.//img', $about);
        $aboutText = $one('.//div[contains(@class,"about-text")]', $about);
        $link = $one('.//a[contains(@class,"about-link")]', $about);
        $sections[] = $this->section('image_text', [
            'image'          => $img ? $this->image($img->getAttribute('src')) : null,
            'image_alt'      => $img?->getAttribute('alt'),
            'image_position' => 'left',
            'heading'        => $text($one('.//h2', $aboutText)),
            'body'           => $paragraphs($aboutText),
            'link_label'     => $link ? trim(str_replace('→', '', $text($link))) : null,
            'link_url'       => $this->link($link?->getAttribute('href')),
            'anchor'         => null,
        ]);

        // "Come and see." — dark call to action with service details.
        $visit = $one('//section[contains(@class,"visit")]');
        $vbtn = $one('.//a[contains(@class,"btn")]', $visit);
        $details = $one('.//div[contains(@class,"visit-details")]', $visit);
        $sections[] = $this->section('call_to_action', [
            'style'        => 'dark',
            'heading'      => $text($one('.//h2', $visit)),
            'body'         => $paragraphs($one('.//div[contains(@class,"visit-inner")]', $visit)),
            'details'      => $details
                ? collect(preg_split('/<br\s*\/?>/i', $this->innerHtml($details)))->map(fn ($l) => '<p>'.trim($l).'</p>')->implode('')
                : null,
            'divider'      => true,
            'button_label' => $text($vbtn),
            'button_url'   => $this->link($vbtn?->getAttribute('href')),
            'anchor'       => $visit->getAttribute('id') ?: null,
        ]);

        // "Still have questions?" — light call to action.
        $cta = $one('//section[contains(@class,"footer-cta")]');
        $cbtn = $one('.//a[contains(@class,"btn")]', $cta);
        $sections[] = $this->section('call_to_action', [
            'style'        => 'light',
            'heading'      => $text($one('.//h2', $cta)),
            'body'         => $paragraphs($cta),
            'details'      => null,
            'divider'      => false,
            'button_label' => $text($cbtn),
            'button_url'   => $this->link($cbtn?->getAttribute('href')),
            'anchor'       => null,
        ]);

        return $sections;
    }

    protected function section(string $type, array $data): array
    {
        return ['type' => $type, 'data' => $data];
    }

    // ── Other pages ──────────────────────────────────────────────────────────

    protected function importContentPage(array $entry, PageStatus $status, int $order): Page
    {
        $raw = file_get_contents("{$this->path}/{$entry['files']['html']}");
        $html = $this->cleanHtml($raw, $entry['title']);
        $doc = trim(strip_tags($html)) === '' ? null : RichContentRenderer::make($html)->toArray();

        $attributes = [
            'title'            => $entry['title'],
            'template'         => PageTemplate::Default,
            'status'           => $status,
            'is_homepage'      => false,
            'sort_order'       => $order,
            'content'          => $doc ?: null,
            'sections'         => null,
            'meta_description' => Str::limit($entry['excerpt'] ?? '', 155, '…') ?: null,
        ];

        // Pages that had a Contact Form 7 form become a Sections page with the CMS contact form.
        if (str_contains($raw, 'wp-block-contact-form-7')) {
            $attributes = array_merge($attributes, [
                'template'         => PageTemplate::Sections,
                'content'          => null,
                'sections'         => array_values(array_filter([
                    $doc ? $this->section('text', ['heading' => $entry['title'], 'body' => trim(strip_tags($html, '<p><a><strong><em><ul><ol><li><br>')), 'divider' => true, 'anchor' => null]) : null,
                    $this->section('contact_form', [
                        'heading'         => $entry['title'],
                        'body'            => self::CONTACT_INTRO,
                        'button_label'    => 'Send message',
                        'success_message' => 'Thank you — your message has been sent. Someone will get back to you personally soon.',
                        'anchor'          => 'contact-form',
                    ]),
                ])),
                'meta_description' => 'Send the Portland Christadelphians a message.',
            ]);
        }

        return $this->savePage($entry['slug'], $attributes, $status);
    }

    protected function cleanHtml(string $html, string $title): string
    {
        // Contact Form 7 markup can't be imported; the form gets rebuilt in Laravel.
        $html = preg_replace('#<div class="wp-block-contact-form-7.*$#s', '', $html);

        // WordPress block classes and empty spacing are noise in the editor.
        $html = preg_replace('/\s+class="wp-block-[^"]*"/', '', $html);
        $html = str_replace(['&nbsp;', "\u{FEFF}"], [' ', ''], $html);

        // A leading heading that repeats the page title duplicates the template's <h1>.
        $html = preg_replace('#^\s*<h[1-2][^>]*>\s*'.preg_quote(e($title), '#').'\s*</h[1-2]>#iu', '', $html);
        $html = preg_replace('#^\s*<h[1-2][^>]*>\s*'.preg_quote($title, '#').'\s*</h[1-2]>#iu', '', $html);

        // Only the template renders an <h1>.
        $html = preg_replace('#<(/?)h1(\s[^>]*)?>#i', '<$1h2>', $html);

        // TipTap expects block content inside list items.
        $html = preg_replace('#<li>(?!\s*<p)(.*?)</li>#s', '<li><p>$1</p></li>', $html);

        // Links back to the old site become local paths.
        $html = preg_replace_callback('/href="([^"]*)"/', fn ($m) => 'href="'.e($this->link(html_entity_decode($m[1]))).'"', $html);

        return trim($html);
    }

    // ── Menu ─────────────────────────────────────────────────────────────────

    /** @param array<string, Page> $pagesByPath */
    protected function importMenu(array $pagesByPath): void
    {
        $menu = Menu::firstOrCreate(['handle' => 'primary'], ['name' => 'Primary navigation']);
        $menu->allItems()->delete();

        $create = function (array $item, ?int $parentId) use ($menu, $pagesByPath, &$create) {
            $page = $pagesByPath[$item['path']] ?? null;

            $menuItem = MenuItem::create([
                'menu_id'    => $menu->id,
                'parent_id'  => $parentId,
                'title'      => $item['label'],
                'type'       => $page ? MenuItemType::Page : MenuItemType::Url,
                'page_id'    => $page?->id,
                'url'        => $page ? null : $this->link($item['url']),
                'target'     => '_self',
                'sort_order' => $item['order'],
                'is_active'  => true,
            ]);

            foreach ($item['children'] as $child) {
                $create($child, $menuItem->id);
            }
        };

        foreach ($this->json('menu.json') as $item) {
            $create($item, null);
        }

        $this->line("  menu     primary: {$menu->allItems()->count()} items");
    }

    // ── Helpers ──────────────────────────────────────────────────────────────

    protected function savePage(string $slug, array $attributes, PageStatus $status): Page
    {
        $page = Page::withTrashed()->firstOrNew(['slug' => $slug]);
        $page->fill($attributes);

        if ($status === PageStatus::Published) {
            $page->published_at ??= now();
        }

        $page->save();

        if ($page->trashed()) {
            $page->restore();
        }

        return $page;
    }

    /** Copies a captured image to the public disk once and returns its disk path. */
    protected function image(string $src): string
    {
        if (! preg_match('#wp-content/uploads/(.+)$#', parse_url($src, PHP_URL_PATH) ?? $src, $m)) {
            throw new RuntimeException("Not an uploads image: {$src}");
        }

        $local = "{$this->path}/media/{$m[1]}";

        if (! is_file($local)) {
            throw new RuntimeException("Captured image missing: {$local}");
        }

        return $this->images[$local] ??= tap('sections/portland-'.basename($local), function (string $target) use ($local) {
            Storage::disk('public')->put($target, file_get_contents($local), 'public');
        });
    }

    protected function link(?string $href): ?string
    {
        if ($href === null || $href === '') {
            return null;
        }

        $href = preg_replace(self::OLD_HOST, '', $href);
        $href = $href === '' ? '/' : $href;

        // Internal paths: drop WordPress's trailing slash, apply known fixes.
        if (str_starts_with($href, '/') && $href !== '/') {
            $href = rtrim($href, '/');
        }

        return self::LINK_FIXES[$href] ?? $href;
    }

    protected function xpath(string $html): DOMXPath
    {
        $dom = new DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8"?><div>'.$html.'</div>', LIBXML_NOERROR);
        libxml_clear_errors();

        return new DOMXPath($dom);
    }

    protected function innerHtml(DOMElement $el): string
    {
        $html = '';
        foreach ($el->childNodes as $child) {
            $html .= $el->ownerDocument->saveHTML($child);
        }

        return trim(preg_replace('/\s+/u', ' ', $html));
    }

    protected function json(string $file): array
    {
        return json_decode(file_get_contents("{$this->path}/{$file}"), true, flags: JSON_THROW_ON_ERROR);
    }
}
