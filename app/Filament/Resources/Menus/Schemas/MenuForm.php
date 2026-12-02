<?php

namespace App\Filament\Resources\Menus\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MenuForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255),

                        TextInput::make('handle')
                            ->required()
                            ->maxLength(100)
                            ->regex('/^[a-z0-9_-]+$/')
                            ->unique(ignoreRecord: true)
                            ->helperText('Lowercase slug used in code, e.g. "primary" or "footer".'),
                    ]),
            ]);
    }
}
