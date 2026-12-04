<?php

namespace App\Filament\Forms;

use App\Models\Theme;
use App\Support\SectionDesign;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Validation\Rule;

/**
 * The collapsible "Design" panel on page-builder sections. Saves into the
 * section's `design` data, rendered by App\Support\SectionDesign.
 *
 * Colours and fonts come only from the active Theme; every Select validates
 * against its own options, so only known names are ever stored.
 */
class DesignPanel
{
    public static function make(bool $backgroundImage = true): Section
    {
        return Section::make('Design')
            ->description('Colours, fonts and spacing. Leave on Default to keep the section’s standard look.')
            ->icon('heroicon-o-paint-brush')
            ->statePath('design')
            ->collapsible()
            ->collapsed()
            ->compact()
            ->schema([
                Fieldset::make('Colours')->columns(3)->schema([
                    static::color('background', 'Background'),
                    static::color('heading_color', 'Heading colour'),
                    static::color('text_color', 'Text colour'),
                    ...($backgroundImage ? [
                        MediaPicker::make('background_image_id')
                            ->label('Background image')
                            ->helperText(null)
                            ->live()
                            ->columnSpan(2),
                        static::select('background_overlay', 'Image darkening', array_map(fn ($o) => $o['label'], SectionDesign::OVERLAYS))
                            ->placeholder('Medium')
                            ->visible(fn (Get $get) => filled($get('background_image_id'))),
                    ] : []),
                    static::color('box', 'Box', [SectionDesign::NO_BOX => 'No box'])
                        ->helperText('A coloured panel behind the content.'),
                ]),
                Fieldset::make('Fonts')->columns(2)->schema([
                    static::font('heading_font', 'Heading font'),
                    static::font('body_font', 'Text font'),
                ]),
                Fieldset::make('Spacing')->columns(3)->schema([
                    static::select('padding_top', 'Padding top', SectionDesign::SIZES),
                    static::select('padding_bottom', 'Padding bottom', SectionDesign::SIZES),
                    static::select('padding_sides', 'Padding sides', SectionDesign::SIZES),
                    static::select('margin_top', 'Margin above', SectionDesign::SIZES)
                        ->helperText('Gap outside the section, showing the page background.'),
                    static::select('margin_bottom', 'Margin below', SectionDesign::SIZES),
                ]),
                Fieldset::make('Layout')->columns(2)->schema([
                    static::select('width', 'Content width', array_map(fn ($w) => $w['label'], SectionDesign::WIDTHS)),
                    static::select('align', 'Alignment', SectionDesign::ALIGNMENTS),
                ]),
            ]);
    }

    /** @param  array<string, string>  $options */
    protected static function select(string $name, string $label, array $options): Select
    {
        return Select::make($name)
            ->label($label)
            ->options($options)
            ->placeholder('Default')
            ->rules(['nullable', Rule::in(array_keys($options))]);
    }

    /** Theme colour picker, each option showing a swatch. */
    protected static function color(string $name, string $label, array $extra = []): Select
    {
        return Select::make($name)
            ->label($label)
            ->native(false)
            ->allowHtml() // labels are built from escaped names and validated hex values only
            ->options(fn () => $extra + static::swatches())
            ->placeholder('Default')
            ->rules(fn () => ['nullable', Rule::in(array_keys($extra + Theme::current()->palette()))]);
    }

    protected static function font(string $name, string $label): Select
    {
        $fonts = array_map(fn ($f) => $f['label'], Theme::availableFonts());

        return static::select($name, $label, $fonts)->placeholder('Theme default');
    }

    /** @return array<string, string> colour key => swatch + name (HTML) */
    public static function swatches(): array
    {
        return array_map(
            fn (array $c) => '<span style="display:inline-flex;align-items:center;gap:.5rem">'
                .'<span style="width:1rem;height:1rem;border-radius:.2rem;border:1px solid rgba(0,0,0,.2);background:'.e($c['value']).'"></span>'
                .e($c['name']).'</span>',
            Theme::current()->palette(),
        );
    }
}
