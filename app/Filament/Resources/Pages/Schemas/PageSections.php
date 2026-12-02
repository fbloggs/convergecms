<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Models\MediaAsset;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;

/**
 * Page-builder sections for the "Sections" template.
 *
 * Each block type is rendered on the site by resources/views/sections/{type}.blade.php.
 * Images are stored on the public disk under "sections/".
 */
class PageSections
{
    public static function make(): Builder
    {
        return Builder::make('sections')
            ->label('Sections')
            ->blocks([
                static::hero(),
                static::text(),
                static::features(),
                static::imageText(),
                static::callToAction(),
                static::contactForm(),
            ])
            ->collapsible()
            ->cloneable()
            ->blockNumbers(false)
            ->addActionLabel('Add section')
            ->columnSpanFull();
    }

    protected static function hero(): Block
    {
        return Block::make('hero')
            ->label(fn (?array $state) => static::label('Hero', $state))
            ->icon(Heroicon::OutlinedPhoto)
            ->schema([
                static::image('background_image', 'Background image'),
                TextInput::make('eyebrow')
                    ->label('Small heading above title')
                    ->placeholder('Portland, Oregon'),
                Grid::make(2)->schema([
                    TextInput::make('heading')->required()->placeholder('Following Jesus,'),
                    TextInput::make('heading_emphasis')
                        ->label('Second line (italic)')
                        ->placeholder('Together'),
                ]),
                Textarea::make('text')->rows(2),
                ...static::button(),
                static::anchor(),
            ]);
    }

    protected static function text(): Block
    {
        return Block::make('text')
            ->label(fn (?array $state) => static::label('Heading + text', $state))
            ->icon(Heroicon::OutlinedBars3BottomLeft)
            ->schema([
                TextInput::make('heading')->required(),
                static::richText('body'),
                Toggle::make('divider')->label('Show divider under heading')->default(true),
                static::anchor(),
            ]);
    }

    protected static function features(): Block
    {
        return Block::make('features')
            ->label(fn (?array $state) => static::label('Feature boxes', $state))
            ->icon(Heroicon::OutlinedSquares2x2)
            ->schema([
                TextInput::make('heading')->helperText('Optional heading above the boxes.'),
                Repeater::make('items')
                    ->label('Boxes')
                    ->schema([
                        TextInput::make('icon')
                            ->label('Icon (emoji)')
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
                    ->addActionLabel('Add box'),
                static::anchor(),
            ]);
    }

    protected static function imageText(): Block
    {
        return Block::make('image_text')
            ->label(fn (?array $state) => static::label('Image + text', $state))
            ->icon(Heroicon::OutlinedNewspaper)
            ->schema([
                Grid::make(2)->schema([
                    static::image('image', 'Image'),
                    Grid::make(1)->schema([
                        TextInput::make('image_alt')->label('Image description (alt text)'),
                        Select::make('image_position')
                            ->options(['left' => 'Image on left', 'right' => 'Image on right'])
                            ->default('left')
                            ->required(),
                    ]),
                ]),
                TextInput::make('heading')->required(),
                static::richText('body'),
                Grid::make(2)->schema([
                    TextInput::make('link_label'),
                    TextInput::make('link_url')->label('Link URL')->placeholder('/about'),
                ]),
                static::anchor(),
            ]);
    }

    protected static function callToAction(): Block
    {
        return Block::make('call_to_action')
            ->label(fn (?array $state) => static::label('Call to action', $state))
            ->icon(Heroicon::OutlinedMegaphone)
            ->schema([
                Select::make('style')
                    ->options(['dark' => 'Dark band', 'light' => 'Light band'])
                    ->default('dark')
                    ->required(),
                TextInput::make('heading')->required(),
                static::richText('body'),
                static::richText('details')
                    ->label('Details (e.g. times and address)')
                    ->helperText('Bold text is highlighted in gold on the dark style.'),
                Toggle::make('divider')->label('Show divider under heading')->default(true),
                ...static::button(),
                static::anchor(),
            ]);
    }

    protected static function contactForm(): Block
    {
        return Block::make('contact_form')
            ->label(fn (?array $state) => static::label('Contact form', $state))
            ->icon(Heroicon::OutlinedEnvelope)
            ->schema([
                TextInput::make('heading')->required()->default('Get in touch'),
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
            ])
            ->maxItems(1);
    }

    // ── Shared fields ────────────────────────────────────────────────────────

    protected static function image(string $name, string $label): FileUpload
    {
        return FileUpload::make($name)
            ->label($label)
            ->image()
            ->acceptedFileTypes(MediaAsset::ACCEPTED_MIME_TYPES) // image() alone allows SVG (stored XSS)
            ->imageEditor()
            ->disk('public')
            ->directory('sections')
            ->visibility('public')
            ->maxSize(10240);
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

    protected static function label(string $type, ?array $state): string
    {
        $heading = trim(($state['heading'] ?? '').' '.($state['heading_emphasis'] ?? ''));

        return $heading !== '' ? "{$type}: {$heading}" : $type;
    }
}
