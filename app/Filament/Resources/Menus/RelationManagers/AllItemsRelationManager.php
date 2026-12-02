<?php

namespace App\Filament\Resources\Menus\RelationManagers;

use App\Enums\MenuItemType;
use App\Models\MenuItem;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AllItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'allItems';

    protected static ?string $title = 'Menu items';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(255),

                Select::make('parent_id')
                    ->label('Parent item')
                    ->options(fn (?MenuItem $record) => $this->getOwnerRecord()->allItems()
                        ->when($record, fn ($q) => $q->whereKeyNot($record->getKey()))
                        ->pluck('title', 'id'))
                    ->placeholder('— Top level —'),

                Select::make('type')
                    ->options(MenuItemType::class)
                    ->default(MenuItemType::Page)
                    ->required()
                    ->live(),

                Select::make('page_id')
                    ->label('Page')
                    ->relationship('page', 'title')
                    ->searchable()
                    ->preload()
                    ->required(fn (Get $get) => static::typeIs($get, MenuItemType::Page))
                    ->visible(fn (Get $get) => static::typeIs($get, MenuItemType::Page)),

                TextInput::make('url')
                    ->label('URL')
                    ->maxLength(255)
                    ->required(fn (Get $get) => static::typeIs($get, MenuItemType::Url))
                    ->visible(fn (Get $get) => static::typeIs($get, MenuItemType::Url)),

                Select::make('target')
                    ->options([
                        '_self'  => 'Same window',
                        '_blank' => 'New window',
                    ])
                    ->default('_self')
                    ->required(),

                TextInput::make('css_class')
                    ->label('CSS class')
                    ->maxLength(255),

                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true)
                    ->inline(false),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->paginated(false)
            ->columns([
                TextColumn::make('title')
                    ->formatStateUsing(fn (string $state, MenuItem $record) => $record->parent_id ? "↳ {$state}" : $state),
                TextColumn::make('parent.title')
                    ->label('Parent')
                    ->placeholder('—'),
                TextColumn::make('type')
                    ->badge()
                    ->color('gray'),
                TextColumn::make('link')
                    ->state(fn (MenuItem $record) => $record->resolvedUrl())
                    ->color('gray'),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->mutateDataUsing(function (array $data): array {
                        $data['sort_order'] = (int) $this->getOwnerRecord()->allItems()->max('sort_order') + 1;

                        return $data;
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    protected static function typeIs(Get $get, MenuItemType $type): bool
    {
        $value = $get('type');

        return ($value instanceof MenuItemType ? $value : MenuItemType::tryFrom((string) $value)) === $type;
    }
}
