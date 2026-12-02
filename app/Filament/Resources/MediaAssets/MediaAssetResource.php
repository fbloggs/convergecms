<?php

namespace App\Filament\Resources\MediaAssets;

use App\Exceptions\MediaInUseException;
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
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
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
        return $schema->components(static::fields());
    }

    /**
     * The upload + metadata fields, shared with the page-section image
     * picker's "upload new image" modal so both paths are equally hardened.
     *
     * @return array<int, \Filament\Schemas\Components\Component>
     */
    public static function fields(): array
    {
        return [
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
        ];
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
                TextColumn::make('used_on')
                    ->label('Used on')
                    ->state(fn (MediaAsset $record) => static::usage()[$record->getKey()] ?? [])
                    ->badge()
                    ->color('gray')
                    ->placeholder('Not used'),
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
                DeleteAction::make()
                    ->before(function (DeleteAction $action, MediaAsset $record) {
                        if ($pages = static::usage()[$record->getKey()] ?? []) {
                            static::refuseDelete(new MediaInUseException($record, $pages));
                            $action->cancel();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->before(function (DeleteBulkAction $action, Collection $records) {
                            $usage = static::usage();
                            $inUse = $records->filter(fn (MediaAsset $r) => isset($usage[$r->getKey()]));

                            if ($inUse->isNotEmpty()) {
                                static::refuseDelete(new MediaInUseException($inUse->first(), $usage[$inUse->first()->getKey()]),
                                    $inUse->count() > 1 ? "{$inUse->count()} of the selected images are in use; nothing was deleted." : null);
                                $action->cancel();
                            }
                        }),
                ]),
            ]);
    }

    /** Page usage, computed once per request (the table asks for it per row). */
    protected static function usage(): array
    {
        return once(fn () => MediaAsset::usage());
    }

    protected static function refuseDelete(MediaInUseException $e, ?string $body = null): void
    {
        Notification::make()
            ->danger()
            ->title('Image is in use')
            ->body($body ?? $e->getMessage())
            ->persistent()
            ->send();
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageMediaAssets::route('/'),
        ];
    }
}
