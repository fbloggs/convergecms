<?php

namespace App\Support\Ai;

use App\Models\MediaAsset;
use App\Models\Theme;
use App\Support\ComponentDesign;
use App\Support\TiptapRenderer;
use Illuminate\Support\Str;

/**
 * "Draft with AI": turns an editor's description into a title, meta description
 * and page-builder sections (the same {type, data} list the Sections template
 * stores), using Claude.
 *
 * Claude's reply is treated as untrusted input: every section is rebuilt here from
 * a whitelist of fields, rich text is sanitized, links go through safeUrl(), and
 * images and colours must be existing Media Library ids and theme keys.
 *
 * The reply schema has no optional fields (the API limits them): Claude sends ""
 * or 0 for "none", and those become null here.
 */
class PageDrafter
{
    /** Tags allowed in rich-text fields; the same set the site import keeps. */
    protected const RICH_TAGS = '<p><a><strong><em><ul><ol><li><br>';

    protected const TYPES = ['hero', 'text', 'features', 'services', 'image_text', 'call_to_action', 'contact_form'];

    public function __construct(protected ClaudeClient $claude) {}

    /**
     * @return array{title: string, meta_description: ?string, sections: array<int, array{type: string, data: array<string, mixed>}>}
     */
    public function draft(string $description): array
    {
        $images = MediaAsset::query()->latest()->limit(100)->get(['id', 'title', 'alt_text']);
        $colors = array_keys(Theme::current()->palette());

        $reply = $this->claude->json(
            $this->system($images->all(), Theme::current()->palette()),
            $description,
            $this->schema($colors),
        );

        $imageIds = $images->pluck('id')->all();

        $sections = collect($reply['sections'] ?? [])
            ->filter(fn ($s) => is_array($s))
            ->map(fn (array $s) => $this->section($s, $imageIds, $colors))
            ->filter()
            ->values();

        // The page builder allows one contact form per page.
        $seenForm = false;
        $sections = $sections->reject(function (array $s) use (&$seenForm) {
            if ($s['type'] !== 'contact_form') {
                return false;
            }

            return $seenForm || ! ($seenForm = true);
        })->values()->all();

        if ($sections === []) {
            throw new AiException('Claude did not return any usable sections. Try describing the page in more detail.');
        }

        return [
            'title' => $this->text($reply['title'] ?? '', 120) ?? 'New page',
            'meta_description' => $this->text($reply['meta_description'] ?? '', 160),
            'sections' => $sections,
        ];
    }

    // ── Prompt and schema ────────────────────────────────────────────────────

    /**
     * @param  array<int, MediaAsset>  $images
     * @param  array<string, array{name: string, value: string}>  $palette
     */
    protected function system(array $images, array $palette): string
    {
        $site = config('site.name');

        $colors = collect($palette)
            ->map(fn ($c, $key) => "- {$key}: {$c['name']} ({$c['value']})")
            ->implode("\n");

        $library = collect($images)
            ->map(fn (MediaAsset $a) => "- {$a->id}: ".Str::limit(trim($a->title.($a->alt_text ? ' — '.$a->alt_text : '')), 120))
            ->implode("\n") ?: '(The Media Library is empty: use 0 for every image.)';

        return <<<PROMPT
        You write web pages for "{$site}", built with a page builder made of stacked sections. An editor describes the page they want; you reply with the page's title, a meta description and its sections, as JSON matching the schema. The editor will review and edit your draft before it is published.

        Every section has the same fields; each type uses only some of them. Set the fields a type doesn't use to "", 0, false or [] (or any value for the enums: they are ignored).
        - hero: a large banner at the top of a page. Uses image_id (background image), eyebrow (small heading above the title), heading, heading_emphasis (optional italic second line), text (one sentence) and button_label/button_url. Use at most one, as the first section.
        - text: uses heading, body (rich) and divider (true shows a short rule under the heading).
        - features: uses heading (optional) and two to four items, each with icon (one emoji), title and text (one or two sentences).
        - services: service or event times. Uses eyebrow, heading, body (rich intro) and one or more items as cards (for example one in person and one online). Each card uses icon, title, details (label/value pairs such as When, Where, Address; values may contain line breaks), button_label/button_url (optional) and note (optional small print, such as a meeting ID).
        - image_text: an image beside text. Uses image_id, image_alt, image_position, heading, body (rich) and button_label/button_url as an optional link.
        - call_to_action: a band. Uses style ("dark" or "light"), heading, body (rich), details (rich, such as times and an address; bold text stands out), divider and button_label/button_url.
        - contact_form: a contact form. Uses heading, body (rich intro) and button_label. At most one per page.

        Writing:
        - Write warm, clear, specific copy that suits the organisation. Avoid filler and clichés.
        - Never invent facts the editor didn't give: addresses, times, phone numbers, email addresses, names, links to other sites, meeting IDs, prices or dates. Where one is needed, write a placeholder in square brackets, e.g. [Street address] or [Zoom meeting ID], so the editor sees what to fill in.
        - Rich-text fields are HTML using only <p>, <strong>, <em>, <a href>, <ul>, <ol>, <li> and <br>. Other fields are plain text.
        - Button and link URLs: a page path such as /contact, an anchor such as #visit that matches another section's anchor, or a placeholder "#". Leave the label and URL empty for no button.
        - Use "" for any text you leave empty and 0 for no image.
        - Anchors are short lowercase words with hyphens, or "".

        Design:
        - background is a theme colour key, or "" for the section's default. Use backgrounds sparingly to separate sections; most sections should use "". Theme colours:
        {$colors}

        Images: only use images from the Media Library, by id, when the title or description fits. Otherwise use 0; the editor will choose one. Media Library:
        {$library}

        A typical page has four to eight sections. Follow the editor's description of what the page should contain.
        PROMPT;
    }

    /**
     * One shared shape for every section type (a union per type makes the schema
     * too large for structured outputs). The prompt says which fields each type uses.
     *
     * @param  array<int, string>  $colors  theme colour keys
     * @return array<string, mixed>
     */
    protected function schema(array $colors): array
    {
        $str = ['type' => 'string'];

        $object = fn (array $properties) => [
            'type' => 'object',
            'properties' => $properties,
            'required' => array_keys($properties),
            'additionalProperties' => false,
        ];

        $item = $object([
            'icon' => $str,
            'title' => $str,
            'text' => $str,
            'details' => ['type' => 'array', 'items' => $object(['label' => $str, 'value' => $str])],
            'note' => $str,
            'button_label' => $str,
            'button_url' => $str,
        ]);

        return $object([
            'title' => $str,
            'meta_description' => $str,
            'sections' => ['type' => 'array', 'items' => $object([
                'type' => ['type' => 'string', 'enum' => self::TYPES],
                'eyebrow' => $str,
                'heading' => $str,
                'heading_emphasis' => $str,
                'text' => $str,
                'body' => $str,
                'details' => $str,
                'image_id' => ['type' => 'integer'],
                'image_alt' => $str,
                'image_position' => ['type' => 'string', 'enum' => ['left', 'right']],
                'style' => ['type' => 'string', 'enum' => ['dark', 'light']],
                'divider' => ['type' => 'boolean'],
                'button_label' => $str,
                'button_url' => $str,
                'items' => ['type' => 'array', 'items' => $item],
                'anchor' => $str,
                'background' => ['type' => 'string', 'enum' => ['', ...$colors]],
            ])],
        ]);
    }

    // ── Cleaning Claude's reply ──────────────────────────────────────────────

    /**
     * Rebuilds one section from known fields only, or returns null if it can't be used.
     *
     * @param  array<int, int>  $imageIds
     * @param  array<int, string>  $colors
     * @return array{type: string, data: array<string, mixed>}|null
     */
    protected function section(array $s, array $imageIds, array $colors): ?array
    {
        $type = $s['type'] ?? null;
        $items = $s['items'] ?? [];
        $button = fn (array $d) => ['button_label' => $this->text($d['button_label'] ?? '', 60), 'button_url' => $this->url($d['button_url'] ?? '')];

        $data = match ($type) {
            'hero' => [
                'background_image_id' => $this->image($s['image_id'] ?? 0, $imageIds),
                'eyebrow' => $this->text($s['eyebrow'] ?? '', 80),
                'heading' => $this->text($s['heading'] ?? '', 120),
                'heading_emphasis' => $this->text($s['heading_emphasis'] ?? '', 120),
                'text' => $this->text($s['text'] ?? '', 400),
            ] + $button($s),
            'text' => [
                'heading' => $this->text($s['heading'] ?? '', 160),
                'body' => $this->rich($s['body'] ?? ''),
                'divider' => (bool) ($s['divider'] ?? true),
            ],
            'features' => [
                'heading' => $this->text($s['heading'] ?? '', 160),
                'items' => $this->list($items, 8, fn (array $i) => [
                    'icon' => $this->emoji($i['icon'] ?? ''),
                    'title' => $this->text($i['title'] ?? '', 120),
                    'text' => $this->text($i['text'] ?? '', 600),
                ], 'title'),
            ],
            'services' => [
                'eyebrow' => $this->text($s['eyebrow'] ?? '', 80),
                'heading' => $this->text($s['heading'] ?? '', 160),
                'intro' => $this->rich($s['body'] ?? ''),
                'cards' => $this->list($items, 6, fn (array $c) => [
                    'icon' => $this->emoji($c['icon'] ?? ''),
                    'title' => $this->text($c['title'] ?? '', 120),
                    'details' => $this->list($c['details'] ?? [], 8, fn (array $d) => [
                        'label' => $this->text($d['label'] ?? '', 60),
                        'value' => $this->text($d['value'] ?? '', 400, multiline: true),
                    ], 'label', 'value'),
                    'note' => $this->text($c['note'] ?? '', 200),
                ] + $button($c), 'title'),
            ],
            'image_text' => [
                'image_id' => $this->image($s['image_id'] ?? 0, $imageIds),
                'image_alt' => $this->text($s['image_alt'] ?? '', 200),
                'image_position' => ($s['image_position'] ?? '') === 'right' ? 'right' : 'left',
                'heading' => $this->text($s['heading'] ?? '', 160),
                'body' => $this->rich($s['body'] ?? ''),
                'link_label' => $this->text($s['button_label'] ?? '', 60),
                'link_url' => $this->url($s['button_url'] ?? ''),
            ],
            'call_to_action' => [
                'style' => ($s['style'] ?? '') === 'light' ? 'light' : 'dark',
                'heading' => $this->text($s['heading'] ?? '', 160),
                'body' => $this->rich($s['body'] ?? ''),
                'details' => $this->rich($s['details'] ?? ''),
                'divider' => (bool) ($s['divider'] ?? true),
            ] + $button($s),
            'contact_form' => [
                'heading' => $this->text($s['heading'] ?? '', 160) ?? 'Get in touch',
                'body' => $this->rich($s['body'] ?? ''),
                'button_label' => $this->text($s['button_label'] ?? '', 60) ?? 'Send message',
                'success_message' => 'Thank you — your message has been sent. Someone will get back to you soon.',
            ],
            default => null,
        };

        if ($data === null) {
            return null;
        }

        // Sections whose form requires a heading, or that are empty without their items.
        $required = ['hero' => 'heading', 'text' => 'heading', 'services' => 'heading', 'image_text' => 'heading', 'call_to_action' => 'heading', 'features' => 'items'];

        if (isset($required[$type]) && blank($data[$required[$type]])) {
            return null;
        }

        if ($type === 'services' && $data['cards'] === []) {
            return null;
        }

        $data['anchor'] = $type === 'contact_form' ? 'contact-form' : (Str::slug((string) ($s['anchor'] ?? '')) ?: null);

        $background = $s['background'] ?? '';
        $data['design'] = in_array($background, $colors, true) ? ['background' => $background] : [];

        return ['type' => $type, 'data' => $data];
    }

    /**
     * Up to $max cleaned items, dropping those missing a required field.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function list(mixed $items, int $max, callable $clean, string ...$required): array
    {
        return collect(is_array($items) ? $items : [])
            ->filter(fn ($i) => is_array($i))
            ->take($max)
            ->map($clean)
            ->filter(fn (array $i) => collect($required)->every(fn ($key) => filled($i[$key])))
            ->values()
            ->all();
    }

    protected function text(mixed $value, int $max, bool $multiline = false): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = strip_tags($value);
        $value = $multiline
            ? preg_replace("/[ \t]+/", ' ', str_replace("\r", '', $value))
            : preg_replace('/\s+/', ' ', $value);
        $value = trim(Str::limit($value, $max, ''));

        return $value === '' ? null : $value;
    }

    /** Limited HTML, then the site's own sanitizing renderer. */
    protected function rich(mixed $value): ?string
    {
        if (! is_string($value) || trim(strip_tags($value)) === '') {
            return null;
        }

        $html = trim(TiptapRenderer::toHtml(strip_tags(Str::limit($value, 6000, ''), self::RICH_TAGS)));

        return $html === '' ? null : $html;
    }

    protected function url(mixed $value): ?string
    {
        return ComponentDesign::safeUrl(is_string($value) ? Str::limit(trim($value), 300, '') : null);
    }

    /** @param  array<int, int>  $imageIds */
    protected function image(mixed $id, array $imageIds): ?int
    {
        return is_int($id) && in_array($id, $imageIds, true) ? $id : null;
    }

    protected function emoji(mixed $value): ?string
    {
        if (! is_string($value) || ($value = trim(strip_tags($value))) === '') {
            return null;
        }

        return mb_substr($value, 0, 8);
    }
}
