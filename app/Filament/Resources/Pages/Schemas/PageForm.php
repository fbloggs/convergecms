<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Models\Page;
use Filament\Forms\Components\CodeEditor;
use Filament\Forms\Components\CodeEditor\Enums\Language;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                // Page attributes in one card above the content, so the content
                // gets the full width. Collapsed when editing; open when creating,
                // where the title and template come first. A validation error
                // inside opens it automatically.
                Section::make('Page settings')
                    ->icon(Heroicon::OutlinedCog6Tooth)
                    ->description(fn (?Page $record) => static::summary($record))
                    ->collapsible()
                    ->collapsed(fn (string $operation) => $operation === 'edit')
                    ->columns(['lg' => 3])
                    ->schema([
                        Group::make()
                            ->columnSpan(['lg' => 2])
                            ->schema([
                                TextInput::make('title')
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('slug')
                                    ->required(fn (string $operation) => $operation === 'edit')
                                    ->maxLength(255)
                                    ->unique(ignoreRecord: true)
                                    ->alphaDash()
                                    ->helperText('Leave blank to generate from the title. Changing this slug breaks existing links.'),

                                Textarea::make('excerpt')
                                    ->rows(3),

                                Grid::make(2)->schema([
                                    Select::make('parent_id')
                                        ->label('Parent page')
                                        ->relationship(
                                            'parent',
                                            'title',
                                            fn ($query, ?Page $record) => $query->when($record, fn ($q) => $q->whereKeyNot($record->getKey())),
                                        )
                                        ->searchable()
                                        ->preload(),

                                    TextInput::make('sort_order')
                                        ->numeric()
                                        ->minValue(0)
                                        ->default(0),
                                ]),
                            ]),

                        Group::make()
                            ->columnSpan(['lg' => 1])
                            ->schema([
                                Select::make('template')
                                    ->options(PageTemplate::class)
                                    ->default(PageTemplate::Default)
                                    ->required()
                                    ->live(),

                                Select::make('status')
                                    // Content Editors may create and edit drafts, and edit pages that are
                                    // already live, but only Site Admins can change a page's status.
                                    // On a live page the field is locked (and not saved) for editors.
                                    ->options(function (?Page $record) {
                                        if (auth()->user()?->isSiteAdmin()) {
                                            return PageStatus::class;
                                        }

                                        $status = $record?->status ?? PageStatus::Draft;

                                        return [$status->value => $status->getLabel()];
                                    })
                                    ->disabled(fn (?Page $record) => static::editorOnLivePage($record))
                                    ->helperText(fn (?Page $record) => static::editorOnLivePage($record)
                                        ? 'This page is live — your changes appear on the site when you save. Only a Site Admin can unpublish it.'
                                        : null)
                                    ->default(PageStatus::Draft)
                                    ->required(),

                                DateTimePicker::make('published_at')
                                    ->label('Publish date')
                                    ->visible(fn () => auth()->user()?->isSiteAdmin()),

                                Toggle::make('is_homepage')
                                    ->label('Homepage')
                                    ->visible(fn () => auth()->user()?->isSiteAdmin()),

                                TextEntry::make('history')
                                    ->label('History')
                                    ->visibleOn('edit')
                                    ->state(fn (?Page $record) => static::history($record)),
                            ]),
                    ]),

                Section::make()
                    ->visible(fn (Get $get) => ! static::usesSections($get))
                    ->schema([
                        RichEditor::make('content')
                            ->json()
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('pages')
                            ->fileAttachmentsVisibility('public')
                            ->extraInputAttributes(['style' => 'min-height: 24rem']),
                    ]),

                Section::make('Page sections')
                    ->description('Build the page from stacked sections. Drag to reorder.')
                    ->visible(fn (Get $get) => static::usesSections($get))
                    ->schema([PageSections::make()]),

                Section::make('SEO')
                    ->collapsible()
                    ->collapsed()
                    ->columns(2)
                    ->schema(static::seoFields()),
            ]);
    }

    /** One line for the collapsed settings card, e.g. "Published · Sections · /about". */
    protected static function summary(?Page $record): ?string
    {
        if (! $record) {
            return null;
        }

        return implode(' · ', array_filter([
            $record->status?->getLabel(),
            $record->template?->getLabel(),
            $record->is_homepage ? 'Homepage' : '/'.$record->slug,
        ]));
    }

    protected static function history(?Page $record): ?string
    {
        if (! $record) {
            return null;
        }

        $created = 'Created by '.($record->creator?->name ?? '—');
        $updated = 'last updated '.$record->updated_at?->diffForHumans().($record->editor ? ' by '.$record->editor->name : '');

        return "{$created}; {$updated}.";
    }

    /** A Content Editor looking at a page that isn't a draft (published or scheduled). */
    protected static function editorOnLivePage(?Page $record): bool
    {
        return ! auth()->user()?->isSiteAdmin()
            && $record !== null
            && $record->status !== PageStatus::Draft;
    }

    protected static function usesSections(Get $get): bool
    {
        $template = $get('template');

        return ($template instanceof PageTemplate ? $template : PageTemplate::tryFrom((string) $template)) === PageTemplate::Sections;
    }

    protected static function seoFields(): array
    {
        return [
            TextInput::make('meta_title')
                ->maxLength(255)
                ->helperText('Defaults to the page title if blank.'),

            TextInput::make('meta_keywords')
                ->maxLength(255),

            Textarea::make('meta_description')
                ->rows(2)
                ->columnSpanFull()
                ->helperText('Keep under 160 characters for best results.'),

            TextInput::make('og_title')
                ->label('OG title')
                ->maxLength(255),

            TextInput::make('og_description')
                ->label('OG description')
                ->maxLength(255),

            Select::make('robots')
                ->options([
                    'index,follow' => 'Index, Follow (default)',
                    'noindex,follow' => 'No Index, Follow',
                    'index,nofollow' => 'Index, No Follow',
                    'noindex,nofollow' => 'No Index, No Follow',
                ])
                ->default('index,follow')
                ->required(),

            TextInput::make('canonical_url')
                ->label('Canonical URL')
                ->url()
                ->maxLength(255),

            CodeEditor::make('schema_markup')
                ->label('Schema markup (JSON-LD)')
                ->language(Language::Json)
                ->columnSpanFull()
                ->formatStateUsing(fn ($state) => is_array($state) ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : $state)
                ->dehydrateStateUsing(fn ($state) => filled($state) ? json_decode($state, true) : null)
                ->rule('nullable')
                ->rule('json'),
        ];
    }
}
