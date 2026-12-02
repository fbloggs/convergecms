<?php

namespace App\Filament\Resources\MediaAssets;

use App\Filament\Resources\MediaAssets\Pages\ManageMediaAssets;
use App\Models\MediaAsset;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Number;
use UnitEnum;

class MediaAssetResource extends Resource
{
    protected static ?string $model = MediaAsset::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?string $navigationLabel = 'Media Library';

    protected static ?string $modelLabel = 'image';

    protected static ?string $slug = 'media';

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Security notes: no preserveFilenames()/custom storage names —
                // Filament stores under a random name whose extension comes
                // from the file's sniffed content, never the client's name.
                SpatieMediaLibraryFileUpload::make('file')
                    ->collection('file')
                    ->disk('public')
                    ->visibility('public')
                    ->maxSize(MediaAsset::MAX_KB)
                    ->image()
                    ->acceptedFileTypes(MediaAsset::ACCEPTED_MIME_TYPES) // image() resets to image/*, which allows SVG
                    ->imageEditor()
                    ->required()
                    ->helperText('JPEG, PNG, GIF or WebP, up to 10 MB.')
                    ->columnSpanFull(),
                TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                TextInput::make('alt_text')
                    ->label('Alt text')
                    ->maxLength(255)
                    ->helperText('Describe the image for screen readers.'),
                Textarea::make('caption')
                    ->rows(2)
                    ->maxLength(1000)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['media', 'uploader']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                SpatieMediaLibraryImageColumn::make('file')
                    ->collection('file')
                    ->conversion('thumb')
                    ->label('')
                    ->square()
                    ->imageSize(64),
                TextColumn::make('title')
                    ->searchable()
                    ->description(fn (MediaAsset $record) => $record->alt_text),
                TextColumn::make('url')
                    ->label('URL')
                    ->state(fn (MediaAsset $record) => $record->url())
                    ->copyable()
                    ->copyMessage('URL copied')
                    ->limit(40)
                    ->icon(Heroicon::OutlinedClipboard),
                TextColumn::make('size')
                    ->state(fn (MediaAsset $record) => $record->file()?->size)
                    ->formatStateUsing(fn ($state) => $state ? Number::fileSize($state) : '—'),
                TextColumn::make('uploader.name')
                    ->label('Uploaded by')
                    ->toggleable(),
                TextColumn::make('created_at')
                    ->label('Uploaded')
                    ->dateTime()
                    ->sortable(),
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

    public static function getPages(): array
    {
        return [
            'index' => ManageMediaAssets::route('/'),
        ];
    }
}
