<?php

namespace App\Support;

use App\Models\MediaAsset;
use App\Models\Theme;

/**
 * The "Design" panel on page-builder sections: background, colours, fonts,
 * spacing, width, box and alignment. Stored in the section's data under `design`.
 *
 * Every choice is a name (a theme colour key, a font key, a size), never a raw CSS
 * value. attributes() looks each name up in a whitelist or the active Theme and
 * outputs only what it finds, so tampered form data can never inject CSS or HTML.
 * Unset choices output nothing, so the section keeps its look from sections.css.
 */
class SectionDesign
{
    /** Spacing scale; each maps to a --cms-space-{size} variable in site.css (smaller on phones). */
    public const SIZES = [
        'none' => 'None',
        'small' => 'Small',
        'medium' => 'Medium',
        'large' => 'Large',
        'xlarge' => 'Extra large',
    ];

    public const WIDTHS = [
        'narrow' => ['label' => 'Narrow (700px)', 'css' => '700px'],
        'medium' => ['label' => 'Medium (900px)', 'css' => '900px'],
        'wide' => ['label' => 'Wide (1200px)', 'css' => '1200px'],
        'full' => ['label' => 'Full width', 'css' => 'none'],
    ];

    public const ALIGNMENTS = ['left' => 'Left', 'center' => 'Centre'];

    /** Dark overlay on a background image, so text on top stays readable. */
    public const OVERLAYS = [
        'none' => ['label' => 'None', 'alpha' => 0],
        'light' => ['label' => 'Light', 'alpha' => 0.25],
        'medium' => ['label' => 'Medium', 'alpha' => 0.45],
        'strong' => ['label' => 'Strong', 'alpha' => 0.65],
    ];

    /** Box choice that removes a section's default box. */
    public const NO_BOX = 'none';

    /**
     * Opening-tag attributes for a section: ` class="…" id="…" style="…"`.
     * Safe to echo unescaped: all parts are escaped or whitelisted.
     *
     * @param  array<int|string, bool|string>  $classes  base classes, as for @class
     */
    public static function attributes(array $data, array $classes, ?string $id = null): string
    {
        $design = is_array($data['design'] ?? null) ? $data['design'] : [];
        $palette = Theme::current()->palette();
        $fonts = Theme::availableFonts();

        $class = [];
        foreach ($classes as $key => $value) {
            if (is_int($key)) {
                $class[] = $value;
            } elseif ($value) {
                $class[] = $key;
            }
        }

        $style = [];
        $color = fn (?string $key) => isset($palette[$key ?? '']) ? "var(--cms-color-{$key})" : null;
        $size = fn (?string $key) => isset(self::SIZES[$key ?? '']) ? "var(--cms-space-{$key})" : null;

        // Background colour and image.
        if ($bg = $color($design['background'] ?? null)) {
            $style[] = "background-color: {$bg}";
        }
        if ($url = MediaAsset::urlFor($design['background_image_id'] ?? null)) {
            $alpha = self::OVERLAYS[$design['background_overlay'] ?? '']['alpha'] ?? self::OVERLAYS['medium']['alpha'];
            $layers = $alpha > 0 ? "linear-gradient(rgba(0, 0, 0, {$alpha}), rgba(0, 0, 0, {$alpha})), " : '';
            $style[] = "background-image: {$layers}url('".self::cssUrl($url)."')";
            $style[] = 'background-size: cover';
            $style[] = 'background-position: center';
            $class[] = 'has-bg-image';
        }

        // Text colours.
        if ($text = $color($design['text_color'] ?? null)) {
            $style[] = "--cms-section-text: {$text}";
            $class[] = 'has-text-color';
        }
        if ($heading = $color($design['heading_color'] ?? null)) {
            $style[] = "--cms-section-heading: {$heading}";
            $class[] = 'has-heading-color';
        }

        // Fonts: override the theme's font variables inside this section.
        if (isset($fonts[$design['heading_font'] ?? ''])) {
            $style[] = '--cms-serif: '.$fonts[$design['heading_font']]['stack'];
        }
        if (isset($fonts[$design['body_font'] ?? ''])) {
            $style[] = '--cms-sans: '.$fonts[$design['body_font']]['stack'];
        }

        // Spacing: padding inside the section, margin outside it.
        foreach (['padding_top' => '--cms-space-above', 'padding_bottom' => '--cms-space-below', 'padding_sides' => '--cms-space-sides'] as $field => $var) {
            if ($value = $size($design[$field] ?? null)) {
                $style[] = "{$var}: {$value}";
            }
        }
        foreach (['margin_top' => 'margin-top', 'margin_bottom' => 'margin-bottom'] as $field => $property) {
            if ($value = $size($design[$field] ?? null)) {
                $style[] = "{$property}: {$value}";
            }
        }

        // Content width and box.
        if (isset(self::WIDTHS[$design['width'] ?? ''])) {
            $style[] = '--cms-content-width: '.self::WIDTHS[$design['width']]['css'];
            $class[] = 'has-width';
        }
        if (($design['box'] ?? null) === self::NO_BOX) {
            $class[] = 'no-box';
        } elseif ($box = $color($design['box'] ?? null)) {
            $style[] = "--cms-box-bg: {$box}";
            $class[] = 'has-box';
        }

        if (isset(self::ALIGNMENTS[$design['align'] ?? ''])) {
            $class[] = 'align-'.$design['align'];
        }

        $id ??= filled($data['anchor'] ?? null) ? (string) $data['anchor'] : null;

        return ' class="'.e(implode(' ', $class)).'"'
            .($id !== null ? ' id="'.e($id).'"' : '')
            .($style ? ' style="'.e(implode('; ', $style).';').'"' : '');
    }

    /** Characters that could end a CSS url('…') string, percent-encoded. */
    protected static function cssUrl(string $url): string
    {
        return strtr($url, ["'" => '%27', '"' => '%22', '(' => '%28', ')' => '%29', '\\' => '%5C', ' ' => '%20', "\n" => '', "\r" => '']);
    }
}
