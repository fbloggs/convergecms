<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * The site theme: named colours and fonts (design tokens).
 *
 * The active theme is output as CSS variables in every public page's <head>
 * (css()), and its colours and fonts are the only choices offered in the page
 * builder's Design panel (App\Support\SectionDesign). Edited by Site Admins on
 * the Theme admin page. Defaults and the font list live in config/theme.php.
 */
class Theme extends Model
{
    public const CACHE_KEY = 'cms.theme.active';

    /** Valid CSS hex colour (#rgb, #rgba, #rrggbb, #rrggbbaa). */
    public const HEX = '/^#(?:[0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/';

    /** Colour keys become CSS variable names, so they are restricted to this. */
    public const KEY = '/^[a-z0-9][a-z0-9-]{0,40}$/';

    protected $fillable = ['name', 'is_active', 'colors', 'extra_colors', 'fonts'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'colors' => 'array',
            'extra_colors' => 'array',
            'fonts' => 'array',
        ];
    }

    protected static function booted(): void
    {
        $forget = fn () => Cache::forget(self::CACHE_KEY);
        static::saved($forget);
        static::deleted($forget);
    }

    /** The active theme (cached), or the config defaults when there is none. */
    public static function current(): static
    {
        $attributes = Cache::rememberForever(self::CACHE_KEY, fn () => static::query()
            ->where('is_active', true)
            ->first()
            ?->only(['id', 'name', 'colors', 'extra_colors', 'fonts']) ?? []);

        return new static($attributes + ['name' => 'Default', 'colors' => [], 'extra_colors' => [], 'fonts' => []]);
    }

    /**
     * Every usable colour, core first, then extras: key => [name, value].
     * Invalid values or keys are skipped, so nothing unsafe reaches CSS.
     *
     * @return array<string, array{name: string, value: string}>
     */
    public function palette(): array
    {
        $palette = [];

        foreach (config('theme.colors') as $key => $core) {
            $value = $this->colors[$key] ?? null;
            $palette[$key] = [
                'name' => $core['label'],
                'value' => is_string($value) && preg_match(self::HEX, $value) ? $value : $core['default'],
            ];
        }

        foreach ($this->extra_colors ?? [] as $extra) {
            $key = $extra['key'] ?? '';
            $value = $extra['value'] ?? '';

            if (is_string($key) && preg_match(self::KEY, $key) && ! isset($palette[$key])
                && is_string($value) && preg_match(self::HEX, $value)) {
                $palette[$key] = ['name' => (string) ($extra['name'] ?? $key), 'value' => $value];
            }
        }

        return $palette;
    }

    /** @return array<string, array{label: string, stack: string}> */
    public static function availableFonts(): array
    {
        return config('theme.fonts');
    }

    /** CSS font stack for a role (heading|body). */
    public function fontStack(string $role): string
    {
        $fonts = static::availableFonts();
        $key = $this->fonts[$role] ?? null;

        return ($fonts[$key] ?? $fonts[config("theme.default_fonts.$role")])['stack'];
    }

    /**
     * The theme as CSS variables. `html:root` outranks the `:root` defaults in
     * site.css, which load later. Core colours are also output under their
     * original names (--cms-cream …), which the stylesheets use.
     */
    public function css(): string
    {
        $vars = [];

        foreach ($this->palette() as $key => $color) {
            $vars[] = "--cms-color-{$key}: {$color['value']}";

            if (isset(config('theme.colors')[$key])) {
                $vars[] = "--cms-{$key}: {$color['value']}";
            }
        }

        $vars[] = '--cms-serif: '.$this->fontStack('heading');
        $vars[] = '--cms-sans: '.$this->fontStack('body');

        return 'html:root{'.implode(';', $vars).'}';
    }
}
