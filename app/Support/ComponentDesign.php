<?php

namespace App\Support;

use App\Models\MediaAsset;
use App\Models\Theme;

/**
 * Style options for components (cards) and their elements, and the code that turns
 * a stored choice into HTML attributes and content.
 *
 * As with SectionDesign, every choice is a name looked up in a whitelist below or
 * in the active Theme, so stored data can never inject CSS or HTML. Unknown names
 * output nothing. Used by the admin form (App\Filament\Forms\ComponentElements)
 * and the views in resources/views/cms-components/.
 */
class ComponentDesign
{
    public const ELEMENT_TYPES = [
        'image' => 'Image',
        'heading' => 'Heading',
        'text' => 'Text',
        'button' => 'Button',
        'icon' => 'Icon',
        'divider' => 'Divider',
        'spacer' => 'Spacer',
        'row' => 'Row (side by side)',
    ];

    /** Element types an editor can fill in when the component is used. */
    public const SLOT_TYPES = ['image', 'heading', 'text', 'button', 'icon'];

    // ── Card (container) ─────────────────────────────────────────────────────

    public const PADDING = ['none' => ['None', '0'], 'small' => ['Small', '1rem'], 'medium' => ['Medium', '1.5rem'], 'large' => ['Large', '2.5rem']];

    public const RADIUS = ['none' => ['Square', '0'], 'small' => ['Slightly rounded', '6px'], 'medium' => ['Rounded', '12px'], 'large' => ['Very rounded', '20px']];

    public const SHADOW = [
        'none' => ['None', 'none'],
        'small' => ['Subtle', '0 1px 3px rgba(44, 37, 25, 0.10), 0 1px 2px rgba(44, 37, 25, 0.06)'],
        'medium' => ['Medium', '0 6px 20px rgba(44, 37, 25, 0.12)'],
        'large' => ['Strong', '0 14px 40px rgba(44, 37, 25, 0.18)'],
    ];

    public const BORDER = ['none' => 'None', 'thin' => 'Thin line', 'accent' => 'Thin line, accent on top'];

    public const ALIGN = ['left' => 'Left', 'center' => 'Centre', 'right' => 'Right'];

    // ── Elements ─────────────────────────────────────────────────────────────

    /** Space above an element (inside a card the section scale is too big). */
    public const SPACE = ['none' => ['None', '0'], 'xsmall' => ['Extra small', '0.5rem'], 'small' => ['Small', '1rem'], 'medium' => ['Medium', '1.5rem'], 'large' => ['Large', '2.5rem']];

    public const IMAGE_SHAPES = [
        'square' => ['Square', 'aspect-ratio: 1 / 1'],
        '4:3' => ['Landscape 4:3', 'aspect-ratio: 4 / 3'],
        '3:2' => ['Landscape 3:2', 'aspect-ratio: 3 / 2'],
        '16:9' => ['Wide 16:9', 'aspect-ratio: 16 / 9'],
        'portrait' => ['Portrait 4:5', 'aspect-ratio: 4 / 5'],
        'h-small' => ['Fixed height, small (160px)', 'height: 160px'],
        'h-medium' => ['Fixed height, medium (240px)', 'height: 240px'],
        'h-large' => ['Fixed height, large (320px)', 'height: 320px'],
        'natural' => ['Natural (no cropping)', ''],
    ];

    public const IMAGE_FIT = ['cover' => 'Crop to fill', 'contain' => 'Fit inside'];

    public const IMAGE_WIDTH = ['full' => ['Full width', '100%'], 'large' => ['Large (75%)', '75%'], 'medium' => ['Half', '50%'], 'small' => ['Small (96px)', '96px'], 'tiny' => ['Tiny (56px)', '56px']];

    public const HEADING_LEVELS = ['h2' => 'H2 (large section heading)', 'h3' => 'H3 (card title)', 'h4' => 'H4 (small)', 'p' => 'Not a heading (styled text)'];

    public const HEADING_SIZES = ['xsmall' => ['Extra small', '0.9rem'], 'small' => ['Small', '1.1rem'], 'medium' => ['Medium', '1.4rem'], 'large' => ['Large', '1.9rem'], 'xlarge' => ['Extra large', 'clamp(2rem, 4vw, 2.8rem)']];

    public const TEXT_SIZES = ['small' => ['Small', '0.95rem'], 'normal' => ['Normal', '1.05rem'], 'large' => ['Large', '1.2rem']];

    public const WEIGHTS = ['light' => ['Light', '300'], 'normal' => ['Normal', '400'], 'bold' => ['Bold', '600']];

    public const BUTTON_STYLES = ['solid' => 'Solid', 'outline' => 'Outline', 'link' => 'Text link with arrow'];

    public const ICON_SIZES = ['small' => ['Small', '1.4rem'], 'medium' => ['Medium', '2rem'], 'large' => ['Large', '3rem']];

    public const DIVIDER_WIDTHS = ['short' => ['Short', '48px'], 'full' => ['Full width', '100%']];

    public const SPACER_SIZES = ['small' => ['Small', '1rem'], 'medium' => ['Medium', '2rem'], 'large' => ['Large', '4rem']];

    public const ROW_GAPS = ['small' => ['Small', '0.75rem'], 'medium' => ['Medium', '1.5rem'], 'large' => ['Large', '2.5rem']];

    public const ROW_ALIGN = ['start' => 'Top', 'center' => 'Middle', 'end' => 'Bottom'];

    /** Fallback content shown in the admin preview for empty slots. */
    public const SAMPLE = [
        'heading' => 'Card title',
        'text' => 'A sentence or two of text, so you can see how the card looks with real content in it.',
        'button' => 'Read more',
        'icon' => '✦',
    ];

    /** @return array<string, string> option key => label, from a [key => [label, css]] list */
    public static function labels(array $options): array
    {
        return array_map(fn ($o) => is_array($o) ? $o[0] : $o, $options);
    }

    /** CSS value for a choice in a [key => [label, css]] list, or null. */
    protected static function css(array $options, mixed $key): ?string
    {
        return is_string($key) && isset($options[$key]) ? $options[$key][1] : null;
    }

    protected static function color(mixed $key): ?string
    {
        return is_string($key) && isset(Theme::current()->palette()[$key]) ? "var(--cms-color-{$key})" : null;
    }

    protected static function font(mixed $key): ?string
    {
        return is_string($key) ? (Theme::availableFonts()[$key]['stack'] ?? null) : null;
    }

    /** ` class="…" style="…"` from class and style lists (safe to echo unescaped). */
    protected static function attrs(array $class, array $style): string
    {
        $style = array_filter($style);

        return ' class="'.e(implode(' ', array_filter($class))).'"'
            .($style ? ' style="'.e(implode('; ', $style).';').'"' : '');
    }

    // ── Attributes ───────────────────────────────────────────────────────────

    /** The card's own opening-tag attributes. */
    public static function cardAttributes(array $container): string
    {
        $style = [];
        $class = ['cms-card'];

        if ($bg = static::color($container['background'] ?? null)) {
            $style[] = "background-color: {$bg}";
        }
        if ($color = static::color($container['text_color'] ?? null)) {
            $style[] = "color: {$color}";
        }
        $style[] = '--cms-card-pad: '.(static::css(self::PADDING, $container['padding'] ?? null) ?? self::PADDING['medium'][1]);

        if ($radius = static::css(self::RADIUS, $container['radius'] ?? null)) {
            $style[] = "border-radius: {$radius}";
        }
        if ($shadow = static::css(self::SHADOW, $container['shadow'] ?? null)) {
            $style[] = "box-shadow: {$shadow}";
        }

        $border = $container['border'] ?? 'none';
        if (in_array($border, ['thin', 'accent'], true)) {
            $style[] = '--cms-card-border: '.(static::color($container['border_color'] ?? null) ?? 'var(--cms-stone)');
            $class[] = "has-border-{$border}";
        }

        if (isset(self::ALIGN[$container['align'] ?? ''])) {
            $style[] = "text-align: {$container['align']}";
        }

        return static::attrs($class, $style);
    }

    /** Attributes shared by every element: type class, space above, alignment, push to bottom. */
    public static function elementAttributes(string $type, array $data, array $class = [], array $style = []): string
    {
        array_unshift($class, 'cms-el', 'cms-el-'.$type);

        if (null !== $space = static::css(self::SPACE, $data['space'] ?? null)) {
            $style[] = "--cms-el-space: {$space}";
        }
        if (isset(self::ALIGN[$data['align'] ?? ''])) {
            $style[] = "text-align: {$data['align']}";
            $class[] = 'align-'.$data['align'];
        }
        if ($data['push_bottom'] ?? false) {
            $class[] = 'push-bottom';
        }

        return static::attrs($class, $style);
    }

    public static function imageAttributes(array $data): string
    {
        $width = static::css(self::IMAGE_WIDTH, $data['width'] ?? null) ?? '100%';
        $fit = isset(self::IMAGE_FIT[$data['fit'] ?? '']) ? $data['fit'] : 'cover';
        $radius = static::css(self::RADIUS, $data['radius'] ?? null);

        return static::elementAttributes('image', $data,
            [($data['bleed'] ?? false) ? 'is-bleed' : null],
            ["--cms-img-width: {$width}", "--cms-img-fit: {$fit}", $radius ? "--cms-img-radius: {$radius}" : null],
        );
    }

    /** ` style="…"` for the image frame: its shape (aspect ratio or fixed height). */
    public static function imageFrameStyle(array $data): string
    {
        $shape = self::IMAGE_SHAPES[$data['shape'] ?? '3:2'][1] ?? self::IMAGE_SHAPES['3:2'][1];

        return $shape === '' ? '' : ' style="'.e($shape).'"';
    }

    /** Attributes for headings and text: size, weight, colour, font. */
    public static function textAttributes(string $type, array $data): string
    {
        $sizes = $type === 'heading' ? self::HEADING_SIZES : self::TEXT_SIZES;

        return static::elementAttributes($type, $data, [], [
            ($size = static::css($sizes, $data['size'] ?? null)) ? "font-size: {$size}" : null,
            ($weight = static::css(self::WEIGHTS, $data['weight'] ?? null)) ? "font-weight: {$weight}" : null,
            ($color = static::color($data['color'] ?? null)) ? "color: {$color}" : null,
            ($font = static::font($data['font'] ?? null)) ? "font-family: {$font}" : null,
            ($data['italic'] ?? false) ? 'font-style: italic' : null,
        ]);
    }

    public static function iconAttributes(array $data): string
    {
        return static::elementAttributes('icon', $data, [], [
            'font-size: '.(static::css(self::ICON_SIZES, $data['size'] ?? null) ?? self::ICON_SIZES['medium'][1]),
        ]);
    }

    public static function dividerAttributes(array $data): string
    {
        return static::elementAttributes('divider', $data, [], [
            '--cms-divider-width: '.(static::css(self::DIVIDER_WIDTHS, $data['width'] ?? null) ?? '48px'),
            '--cms-divider-color: '.(static::color($data['color'] ?? null) ?? 'var(--cms-gold)'),
        ]);
    }

    public static function spacerAttributes(array $data): string
    {
        return static::elementAttributes('spacer', $data, [], [
            'height: '.(static::css(self::SPACER_SIZES, $data['size'] ?? null) ?? '2rem'),
        ]);
    }

    public static function rowAttributes(array $data): string
    {
        $align = ['start' => 'flex-start', 'center' => 'center', 'end' => 'flex-end'][$data['vertical'] ?? ''] ?? 'flex-start';

        return static::elementAttributes('row', $data, [($data['stack'] ?? true) ? 'stacks' : null], [
            'gap: '.(static::css(self::ROW_GAPS, $data['gap'] ?? null) ?? '1rem'),
            "align-items: {$align}",
        ]);
    }

    /** CSS classes for a button style. */
    public static function buttonClass(array $data): string
    {
        return match ($data['style'] ?? 'outline') {
            'solid' => 'cms-btn cms-btn-solid',
            'link' => 'cms-text-link',
            default => 'cms-btn cms-btn-dark',
        };
    }

    // ── Content ──────────────────────────────────────────────────────────────

    /**
     * An element's content: the editor's slot value when the element is a slot and
     * the value is filled, else the component's own (fixed or default) content,
     * else, in the admin preview, sample content.
     *
     * @param  array<string, mixed>  $slots  slot key => values, from the card
     */
    public static function value(array $element, array $slots, string $field, bool $preview = false): mixed
    {
        $data = $element['data'];
        $key = $data['key'] ?? null;

        if (($data['slot'] ?? false) && $key !== null && static::hasContent($slots[$key][$field] ?? null)) {
            return $slots[$key][$field];
        }

        if (static::hasContent($own = $data[$field] ?? null)) {
            return $own;
        }

        return $preview ? (self::SAMPLE[$element['type']] ?? null) : null;
    }

    /**
     * Whether a value has content. Rich text counts as empty when it renders to no
     * visible text (an editor left holding just "<p></p>" or an empty document).
     */
    protected static function hasContent(mixed $value): bool
    {
        if (is_array($value) || (is_string($value) && str_contains($value, '<'))) {
            $html = TiptapRenderer::toHtml($value);

            return trim(html_entity_decode(strip_tags($html, '<img>'))) !== '';
        }

        return filled($value);
    }

    /** Image URL and alt text for an image element, or null. */
    public static function image(array $element, array $slots): ?array
    {
        $id = static::value($element, $slots, 'image_id');
        $asset = is_numeric($id) ? MediaAsset::with('media')->find($id) : null;

        if (! $url = $asset?->url()) {
            return null;
        }

        $alt = static::value($element, $slots, 'alt') ?? $asset->alt_text ?? '';

        return ['url' => $url, 'alt' => (string) $alt];
    }

    /**
     * A link target safe to put in href: site paths, #anchors, http(s), mailto and
     * tel. Anything else (javascript: …) gives null.
     */
    public static function safeUrl(mixed $url): ?string
    {
        if (! is_string($url) || ($url = trim($url)) === '') {
            return null;
        }

        return preg_match('~^(/(?!/)|#|https?://|mailto:|tel:)~i', $url) ? $url : null;
    }
}
