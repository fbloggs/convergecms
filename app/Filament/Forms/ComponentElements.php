<?php

namespace App\Filament\Forms;

use App\Models\Theme;
use App\Support\ComponentDesign as CD;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * The element blocks a Site Admin arranges to build a component (Content →
 * Components). Each element has its content, an "Editors fill this in" switch that
 * makes it a slot, and style choices, all from whitelists in ComponentDesign.
 *
 * Every field is live, so the preview beside the form follows each change.
 */
class ComponentElements
{
    public static function make(): Builder
    {
        return static::builder('elements', withRow: true)
            ->label('Elements')
            ->helperText('Top to bottom, as they appear in the card. Drag to reorder.');
    }

    protected static function builder(string $name, bool $withRow): Builder
    {
        $blocks = [
            static::image(),
            static::heading(),
            static::text(),
            static::button(),
            static::icon(),
            static::divider(),
            static::spacer(),
        ];

        if ($withRow) {
            $blocks[] = static::row();
        }

        return Builder::make($name)
            ->blocks($blocks)
            ->live()
            ->collapsible()
            ->cloneable()
            ->blockNumbers(false)
            ->addActionLabel('Add element')
            ->blockPickerColumns(2)
            ->columnSpanFull();
    }

    // ── Blocks ───────────────────────────────────────────────────────────────

    protected static function image(): Block
    {
        return static::block('image', Heroicon::OutlinedPhoto, [
            MediaPicker::make('image_id')
                ->label(fn (Get $get) => $get('slot') ? 'Default image (optional)' : 'Image')
                ->helperText(null)
                ->live(),
            TextInput::make('alt')->label('Image description (alt text)')->live(onBlur: true)
                ->helperText('Blank uses the alt text from the Media Library.'),
        ], [
            static::select('shape', 'Shape', CD::labels(CD::IMAGE_SHAPES))->default('3:2')->selectablePlaceholder(false),
            static::select('fit', 'Fit', CD::IMAGE_FIT)->default('cover')->selectablePlaceholder(false),
            static::select('width', 'Width', CD::labels(CD::IMAGE_WIDTH))->placeholder('Full width'),
            static::select('radius', 'Corners', CD::labels(CD::RADIUS))->placeholder('Square'),
            Toggle::make('bleed')->label('Run to the card’s edges')->live()
                ->helperText('Ignores the card padding, e.g. for an image across the top.'),
        ]);
    }

    protected static function heading(): Block
    {
        return static::block('heading', Heroicon::OutlinedH1, [
            TextInput::make('text')
                ->label(fn (Get $get) => $get('slot') ? 'Default text (optional)' : 'Text')
                ->maxLength(200)->live(onBlur: true),
        ], [
            static::select('level', 'Type', CD::HEADING_LEVELS)->default('h3')->selectablePlaceholder(false),
            static::select('size', 'Size', CD::labels(CD::HEADING_SIZES))->placeholder('Medium'),
            ...static::typography(),
        ]);
    }

    protected static function text(): Block
    {
        return static::block('text', Heroicon::OutlinedBars3BottomLeft, [
            RichEditor::make('body')
                ->label(fn (Get $get) => $get('slot') ? 'Default text (optional)' : 'Text')
                ->toolbarButtons([['bold', 'italic', 'link'], ['bulletList'], ['undo', 'redo']])
                ->live(onBlur: true),
        ], [
            static::select('size', 'Size', CD::labels(CD::TEXT_SIZES))->placeholder('Normal'),
            ...static::typography(),
        ]);
    }

    protected static function button(): Block
    {
        return static::block('button', Heroicon::OutlinedCursorArrowRays, [
            Grid::make(2)->schema([
                TextInput::make('label')
                    ->label(fn (Get $get) => $get('slot') ? 'Default label' : 'Label')
                    ->placeholder('Read more')->maxLength(60)->live(onBlur: true),
                TextInput::make('url')
                    ->label(fn (Get $get) => $get('slot') ? 'Default link (optional)' : 'Link')
                    ->placeholder('/about or https://…')->live(onBlur: true)
                    ->rules(['nullable', 'regex:~^(/(?!/)|#|https?://|mailto:|tel:)~i'])
                    ->validationMessages(['regex' => 'Use a site path like /about, an #anchor, or a full https:// link.']),
            ]),
        ], [
            static::select('style', 'Style', CD::BUTTON_STYLES)->default('outline')->selectablePlaceholder(false),
            Toggle::make('full_width')->label('Full width')->live(),
        ]);
    }

    protected static function icon(): Block
    {
        return static::block('icon', Heroicon::OutlinedFaceSmile, [
            TextInput::make('icon')
                ->label(fn (Get $get) => $get('slot') ? 'Default icon (optional)' : 'Icon (emoji)')
                ->maxLength(8)->placeholder('📖')->live(onBlur: true),
        ], [
            static::select('size', 'Size', CD::labels(CD::ICON_SIZES))->placeholder('Medium'),
        ]);
    }

    protected static function divider(): Block
    {
        return static::block('divider', Heroicon::OutlinedMinus, [], [
            static::select('width', 'Length', CD::labels(CD::DIVIDER_WIDTHS))->placeholder('Short'),
            static::color('color', 'Colour')->placeholder('Gold'),
        ], slot: false);
    }

    protected static function spacer(): Block
    {
        return static::block('spacer', Heroicon::OutlinedArrowsUpDown, [
            static::select('size', 'Height', CD::labels(CD::SPACER_SIZES))->placeholder('Medium'),
        ], [], slot: false);
    }

    protected static function row(): Block
    {
        return static::block('row', Heroicon::OutlinedViewColumns, [
            static::builder('children', withRow: false)
                ->label('Side by side')
                ->helperText('Elements placed next to each other, left to right.')
                ->addActionLabel('Add element to row'),
        ], [
            static::select('gap', 'Gap', CD::labels(CD::ROW_GAPS))->placeholder('Small'),
            static::select('vertical', 'Line up', CD::ROW_ALIGN)->placeholder('Top'),
            Toggle::make('stack')->label('Stack on phones')->default(true)->live(),
        ], slot: false);
    }

    // ── Shared parts ─────────────────────────────────────────────────────────

    /**
     * @param  array<int, mixed>  $content  content fields
     * @param  array<int, mixed>  $style  element-specific style fields
     */
    protected static function block(string $type, Heroicon $icon, array $content, array $style, bool $slot = true): Block
    {
        $typeLabel = CD::ELEMENT_TYPES[$type];

        return Block::make($type)
            ->label(function (?array $state) use ($typeLabel, $slot) {
                if (! $slot || ! ($state['slot'] ?? false)) {
                    return $typeLabel;
                }

                return $typeLabel.' · filled in by editors'.(filled($state['slot_label'] ?? null) ? ': '.$state['slot_label'] : '');
            })
            ->icon($icon)
            ->schema([
                // Stable id that ties an editor's slot content to this element.
                Hidden::make('key')->default(fn () => 'e-'.Str::lower(Str::random(8))),
                ...($slot ? [
                    Grid::make(2)->schema([
                        Toggle::make('slot')
                            ->label('Editors fill this in')
                            ->helperText('Off: the same in every card. On: each card has its own.')
                            ->live(),
                        TextInput::make('slot_label')
                            ->label('Field name for editors')
                            ->placeholder($typeLabel)
                            ->maxLength(40)
                            ->live(onBlur: true)
                            ->visible(fn (Get $get) => (bool) $get('slot')),
                    ]),
                ] : []),
                ...$content,
                Fieldset::make('Style')->columns(3)->schema([
                    ...$style,
                    static::select('space', 'Space above', CD::labels(CD::SPACE))->placeholder('Small'),
                    ...($type === 'spacer' || $type === 'row' ? [] : [
                        static::select('align', 'Alignment', CD::ALIGN)->placeholder('Card default'),
                    ]),
                    Toggle::make('push_bottom')
                        ->label('Push to bottom of card')
                        ->helperText('Lines this up across cards of different heights.')
                        ->live(),
                ]),
            ]);
    }

    /** @return array<int, mixed> colour, weight, italic and font for headings and text */
    protected static function typography(): array
    {
        $fonts = array_map(fn ($f) => $f['label'], Theme::availableFonts());

        return [
            static::color('color', 'Colour'),
            static::select('weight', 'Weight', CD::labels(CD::WEIGHTS)),
            static::select('font', 'Font', $fonts)->placeholder('Theme default'),
            Toggle::make('italic')->label('Italic')->live(),
        ];
    }

    /** @param  array<string, string>  $options */
    public static function select(string $name, string $label, array $options): Select
    {
        return Select::make($name)
            ->label($label)
            ->options($options)
            ->placeholder('Default')
            ->live()
            ->rules(['nullable', Rule::in(array_keys($options))]);
    }

    public static function color(string $name, string $label): Select
    {
        return Select::make($name)
            ->label($label)
            ->native(false)
            ->allowHtml() // labels are escaped names and validated hex values only
            ->options(fn () => DesignPanel::swatches())
            ->placeholder('Default')
            ->live()
            ->rules(fn () => ['nullable', Rule::in(array_keys(Theme::current()->palette()))]);
    }
}
