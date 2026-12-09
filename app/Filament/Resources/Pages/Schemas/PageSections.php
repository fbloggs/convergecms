<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Filament\Forms\CardSlots;
use App\Filament\Forms\DesignPanel;
use App\Filament\Forms\MediaPicker;
use App\Models\DesignComponent;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

/**
 * Page-builder sections for the "Sections" template.
 *
 * Each block type is rendered on the site by resources/views/sections/{type}.blade.php.
 * Images are Media Library items: sections store a MediaAsset id
 * (see MediaAsset::SECTION_KEYS).
 */
class PageSections
{
    /** One line per block for the "Add section" picker. */
    public const DESCRIPTIONS = [
        'hero' => 'A large banner with a title, short text and a button. Usually first.',
        'text' => 'A heading followed by paragraphs of text.',
        'features' => 'A row of boxes, each with an icon, a title and a sentence or two.',
        'services' => 'Service or event times as cards, such as in person and online.',
        'image_text' => 'A picture beside a heading, text and a link.',
        'call_to_action' => 'A coloured band that invites visitors to do something.',
        'card_grid' => 'Cards in a grid, using a design from Content → Components.',
        'contact_form' => 'A form visitors use to send you a message. One per page.',
    ];

    public const HEADING_HELP = 'Shown on the site. Also names this section in the editor, unless it has been renamed.';

    public static function make(): Builder
    {
        return Builder::make('sections')
            ->label('Sections')
            ->blocks([
                static::hero(),
                static::text(),
                static::features(),
                static::services(),
                static::imageText(),
                static::callToAction(),
                static::cardGrid(),
                static::contactForm(),
            ])
            ->collapsible()
            ->cloneable()
            ->extraItemActions([static::saveAction(), static::renameAction()])
            ->blockNumbers(false)
            // The picker shows a card per block (thumbnail, name, description): see blockLabel().
            ->blockPickerColumns(['default' => 2, 'lg' => 4])
            ->blockPickerWidth(Width::FourExtraLarge)
            ->addActionLabel('Add section')
            ->columnSpanFull();
    }

    protected static function hero(): Block
    {
        return Block::make('hero')
            ->label(static::blockLabel('hero', 'Hero'))
            ->icon(Heroicon::OutlinedPhoto)
            ->schema([
                static::sectionName(),
                static::image('background_image_id', 'Background image'),
                TextInput::make('eyebrow')
                    ->label('Small heading above title')
                    ->placeholder('e.g. Welcome'),
                Grid::make(2)->schema([
                    TextInput::make('heading')->required()->placeholder('e.g. Our church')->helperText(static::HEADING_HELP),
                    TextInput::make('heading_emphasis')
                        ->label('Second line (italic)')
                        ->placeholder('e.g. Together'),
                ]),
                Textarea::make('text')->rows(2),
                ...static::button(),
                static::anchor(),
                DesignPanel::make(backgroundImage: false),
            ]);
    }

    protected static function text(): Block
    {
        return Block::make('text')
            ->label(static::blockLabel('text', 'Heading + text'))
            ->icon(Heroicon::OutlinedBars3BottomLeft)
            ->schema([
                static::sectionName(),
                TextInput::make('heading')->required()->helperText(static::HEADING_HELP),
                static::richText('body'),
                Toggle::make('divider')->label('Show divider under heading')->default(true),
                static::anchor(),
                DesignPanel::make(),
            ]);
    }

    protected static function features(): Block
    {
        return Block::make('features')
            ->label(static::blockLabel('features', 'Feature boxes'))
            ->icon(Heroicon::OutlinedSquares2x2)
            ->schema([
                static::sectionName(),
                TextInput::make('heading')->helperText('Optional heading above the boxes. Also names this section in the editor.'),
                Repeater::make('items')
                    ->label('Boxes')
                    ->schema([
                        TextInput::make('icon')
                            ->label('Icon (emoji)')
                            ->helperText('Optional. Leave empty for no icon.')
                            ->maxLength(8)
                            ->placeholder('📖'),
                        TextInput::make('title')->required(),
                        Textarea::make('text')->rows(3),
                    ])
                    ->columns(1)
                    ->grid(3)
                    ->minItems(1)
                    ->defaultItems(3)
                    ->itemLabel(fn (array $state) => $state['title'] ?? null)
                    ->collapsible()
                    ->cloneable()
                    ->addActionLabel('Add box'),
                static::anchor(),
                DesignPanel::make(),
            ]);
    }

    protected static function services(): Block
    {
        return Block::make('services')
            ->label(static::blockLabel('services', 'Service times'))
            ->icon(Heroicon::OutlinedCalendarDays)
            ->schema([
                static::sectionName(),
                TextInput::make('eyebrow')
                    ->label('Small heading above title')
                    ->placeholder('e.g. Services'),
                TextInput::make('heading')->required()->placeholder('e.g. Join us')->helperText(static::HEADING_HELP),
                static::richText('intro')->label('Intro text'),
                Repeater::make('cards')
                    ->label('Cards')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('icon')
                                ->label('Icon (emoji)')
                                ->helperText('Optional. Leave empty for no icon.')
                                ->maxLength(8)
                                ->placeholder('⛪'),
                            TextInput::make('title')->required()->placeholder('In person'),
                        ]),
                        Repeater::make('details')
                            ->label('Details')
                            ->schema([
                                TextInput::make('label')->required()->placeholder('When'),
                                Textarea::make('value')
                                    ->required()
                                    ->rows(2)
                                    ->placeholder('Sundays, 10:00 – 11:00 AM'),
                            ])
                            ->columns(2)
                            ->defaultItems(2)
                            ->itemLabel(fn (array $state) => $state['label'] ?? null)
                            ->cloneable()
                            ->addActionLabel('Add detail'),
                        ...static::button(),
                        TextInput::make('note')
                            ->label('Small print')
                            ->helperText('Optional, e.g. a Zoom meeting ID and passcode.'),
                    ])
                    ->grid(2)
                    ->minItems(1)
                    ->defaultItems(2)
                    ->itemLabel(fn (array $state) => $state['title'] ?? null)
                    ->collapsible()
                    ->cloneable()
                    ->addActionLabel('Add card'),
                static::anchor(),
                DesignPanel::make(),
            ]);
    }

    protected static function imageText(): Block
    {
        return Block::make('image_text')
            ->label(static::blockLabel('image_text', 'Image + text'))
            ->icon(Heroicon::OutlinedNewspaper)
            ->schema([
                static::sectionName(),
                Grid::make(2)->schema([
                    static::image('image_id', 'Image'),
                    Grid::make(1)->schema([
                        TextInput::make('image_alt')
                            ->label('Image description (alt text)')
                            ->helperText('Leave blank to use the alt text from the Media Library.'),
                        Select::make('image_position')
                            ->options(['left' => 'Image on left', 'right' => 'Image on right'])
                            ->default('left')
                            ->required(),
                    ]),
                ]),
                TextInput::make('heading')->required()->helperText(static::HEADING_HELP),
                static::richText('body'),
                Grid::make(2)->schema([
                    TextInput::make('link_label'),
                    TextInput::make('link_url')->label('Link URL')->placeholder('/about'),
                ]),
                static::anchor(),
                DesignPanel::make(),
            ]);
    }

    protected static function callToAction(): Block
    {
        return Block::make('call_to_action')
            ->label(static::blockLabel('call_to_action', 'Call to action'))
            ->icon(Heroicon::OutlinedMegaphone)
            ->schema([
                static::sectionName(),
                Select::make('style')
                    ->options(['dark' => 'Dark band', 'light' => 'Light band'])
                    ->default('dark')
                    ->required(),
                TextInput::make('heading')->required()->helperText(static::HEADING_HELP),
                static::richText('body'),
                static::richText('details')
                    ->label('Details (e.g. times and address)')
                    ->helperText('Bold text is highlighted in gold on the dark style.'),
                Toggle::make('divider')->label('Show divider under heading')->default(true),
                ...static::button(),
                static::anchor(),
                DesignPanel::make(),
            ]);
    }

    /** Cards made from a component (Content → Components), one form per card from its slots. */
    protected static function cardGrid(): Block
    {
        return Block::make('card_grid')
            ->label(static::blockLabel('card_grid', 'Card grid'))
            ->icon(Heroicon::OutlinedRectangleGroup)
            ->schema([
                static::sectionName(),
                TextInput::make('heading')->helperText('Optional heading above the cards. Also names this section in the editor.'),
                static::richText('intro')->label('Intro text (optional)'),
                Grid::make(2)->schema([
                    Select::make('component_id')
                        ->label('Card design')
                        ->options(fn () => DesignComponent::orderBy('name')->pluck('name', 'id'))
                        ->required()
                        ->live()
                        ->rules(['exists:design_components,id'])
                        ->helperText('Designs are made under Content → Components.'),
                    Select::make('columns')
                        ->label('Cards per row')
                        ->options([1 => '1', 2 => '2', 3 => '3', 4 => '4'])
                        ->default(3)
                        ->selectablePlaceholder(false)
                        ->in([1, 2, 3, 4])
                        ->helperText('Fewer on tablets and phones.'),
                ]),
                Repeater::make('cards')
                    ->label('Cards')
                    ->schema(fn (Get $get) => CardSlots::for($get('component_id')))
                    ->visible(fn (Get $get) => filled($get('component_id')))
                    ->itemLabel(fn (array $state, Get $get) => CardSlots::label($get('component_id'), $state))
                    ->collapsible()
                    ->cloneable()
                    ->defaultItems(1)
                    ->addActionLabel('Add card'),
                static::anchor(),
                DesignPanel::make(),
            ]);
    }

    protected static function contactForm(): Block
    {
        return Block::make('contact_form')
            ->label(static::blockLabel('contact_form', 'Contact form'))
            ->icon(Heroicon::OutlinedEnvelope)
            ->schema([
                static::sectionName(),
                TextInput::make('heading')->required()->default('Get in touch')->helperText(static::HEADING_HELP),
                static::richText('body')->label('Intro text'),
                Grid::make(2)->schema([
                    TextInput::make('button_label')->default('Send message')->required(),
                    TextInput::make('success_message')
                        ->default('Thank you — your message has been sent. Someone will get back to you soon.')
                        ->required(),
                ]),
                TextInput::make('anchor')
                    ->label('Anchor ID')
                    ->default('contact-form')
                    ->disabled()
                    ->dehydrated()
                    ->helperText('Fixed, so the page scrolls back to the form after sending.'),
                DesignPanel::make(),
            ])
            ->maxItems(1);
    }

    /**
     * A check mark on each section, before clone and delete, that saves the whole
     * page, so a long page needn't be scrolled to the Save button. Only on the edit
     * screen: on create, saving makes the page and leaves the screen.
     */
    protected static function saveAction(): Action
    {
        return Action::make('savePage')
            ->icon(Heroicon::Check)
            ->tooltip('Save page')
            ->color('success')
            ->visible(fn ($livewire) => $livewire instanceof EditRecord)
            ->action(fn (EditRecord $livewire) => $livewire->save());
    }

    // ── Shared fields ────────────────────────────────────────────────────────

    /** Images come from the Media Library; the section stores the MediaAsset id. */
    protected static function image(string $name, string $label): Select
    {
        return MediaPicker::make($name)->label($label);
    }

    protected static function richText(string $name): RichEditor
    {
        return RichEditor::make($name)
            ->toolbarButtons([['bold', 'italic', 'link'], ['bulletList'], ['undo', 'redo']]);
    }

    /** @return array<int, Grid> */
    protected static function button(): array
    {
        return [
            Grid::make(2)->schema([
                TextInput::make('button_label'),
                TextInput::make('button_url')
                    ->label('Button URL')
                    ->placeholder('/contact or #visit'),
            ]),
        ];
    }

    protected static function anchor(): TextInput
    {
        return TextInput::make('anchor')
            ->label('Anchor ID')
            ->alphaDash()
            ->helperText('Optional. Lets buttons jump here, e.g. "visit" is reached with #visit.');
    }

    /**
     * The section's editor-only name, set with the pencil (renameAction). Hidden, but
     * part of the block so it is kept on save; never shown on the site.
     */
    protected static function sectionName(): Hidden
    {
        return Hidden::make('admin_label');
    }

    /** Pencil on each section (Site Admins only): rename the section in a dialog. */
    protected static function renameAction(): Action
    {
        return Action::make('renameSection')
            ->icon(Heroicon::PencilSquare)
            ->tooltip('Rename section')
            ->visible(fn () => (bool) auth()->user()?->isSiteAdmin())
            ->modalHeading('Rename section')
            ->modalDescription('The name is only shown here in the editor, never on the site. Leave it blank to name the section after its heading.')
            ->modalSubmitActionLabel('Rename')
            ->modalWidth('md')
            ->fillForm(fn (array $arguments, Builder $component) => [
                'admin_label' => $component->getRawState()[$arguments['item']]['data']['admin_label'] ?? null,
            ])
            ->schema([
                TextInput::make('admin_label')->label('Section name')->maxLength(80)->autofocus(),
            ])
            ->action(function (array $arguments, array $data, Builder $component): void {
                abort_unless(auth()->user()?->isSiteAdmin(), 403);

                $items = $component->getRawState() ?? [];

                if (! array_key_exists($arguments['item'], $items)) {
                    return;
                }

                $items[$arguments['item']]['data']['admin_label'] = filled($data['admin_label'] ?? null) ? trim($data['admin_label']) : null;
                $component->rawState($items);
                $component->callAfterStateUpdated();
            });
    }

    /**
     * A block's label. Filament asks for it without state only in the "Add section"
     * picker, which prints an HtmlString as HTML: there it is a card with a
     * thumbnail and description. On a section it is the plain label() text.
     */
    protected static function blockLabel(string $type, string $name): Closure
    {
        return fn (?array $state = null) => $state === null
            ? new HtmlString(view('filament.block-picker.card', [
                'type' => $type,
                'label' => $name,
                'description' => static::DESCRIPTIONS[$type],
            ])->render())
            : static::label($name, $state);
    }

    /** Editor label: "Type: section name", else "Type: heading", else "Type". */
    protected static function label(string $type, ?array $state): string
    {
        if (filled($name = trim((string) ($state['admin_label'] ?? '')))) {
            return "{$type}: {$name}";
        }

        $heading = trim(($state['heading'] ?? '').' '.($state['heading_emphasis'] ?? ''));

        return $heading !== '' ? "{$type}: {$heading}" : $type;
    }
}
