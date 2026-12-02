<?php

namespace App\Filament\Resources\ContactMessages;

use App\Filament\Resources\ContactMessages\Pages\ManageContactMessages;
use App\Models\ContactMessage;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use UnitEnum;

class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxArrowDown;

    protected static string|UnitEnum|null $navigationGroup = 'Content';

    protected static ?string $navigationLabel = 'Messages';

    protected static ?string $modelLabel = 'message';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'subject';

    public static function getNavigationBadge(): ?string
    {
        $unread = ContactMessage::unread()->count();

        return $unread > 0 ? (string) $unread : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Unread messages';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)->schema([
                TextEntry::make('name'),
                TextEntry::make('email')->copyable(),
                TextEntry::make('subject')->columnSpanFull(),
                TextEntry::make('message')
                    ->placeholder('(No message — just the subject.)')
                    ->columnSpanFull()
                    ->extraAttributes(['style' => 'white-space: pre-line']),
                TextEntry::make('created_at')->label('Received')->dateTime(),
                TextEntry::make('page.title')->label('Sent from page')->placeholder('—'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordClasses(fn (ContactMessage $record) => $record->isRead() ? null : 'font-semibold')
            ->columns([
                IconColumn::make('read_at')
                    ->label('')
                    ->state(fn (ContactMessage $record) => ! $record->isRead())
                    ->boolean()
                    ->trueIcon(Heroicon::Envelope)
                    ->falseIcon(Heroicon::OutlinedEnvelopeOpen)
                    ->trueColor('primary')
                    ->falseColor('gray')
                    ->tooltip(fn (ContactMessage $record) => $record->isRead() ? 'Read' : 'Unread'),
                TextColumn::make('name')->searchable(),
                TextColumn::make('email')->searchable()->toggleable(),
                TextColumn::make('subject')
                    ->searchable()
                    ->description(fn (ContactMessage $record) => str($record->message)->squish()->limit(80))
                    ->wrap(),
                TextColumn::make('created_at')->label('Received')->since()->sortable()
                    ->tooltip(fn (ContactMessage $record) => $record->created_at->toDayDateTimeString()),
            ])
            ->filters([
                TernaryFilter::make('read_at')
                    ->label('Status')
                    ->nullable()
                    ->placeholder('All messages')
                    ->trueLabel('Read')
                    ->falseLabel('Unread'),
            ])
            ->recordActions([
                ViewAction::make()
                    ->modalHeading(fn (ContactMessage $record) => $record->subject)
                    // Runs as the modal opens: opening a message marks it read.
                    ->mutateRecordDataUsing(function (array $data, ContactMessage $record): array {
                        $record->markAsRead();

                        return $data;
                    })
                    ->extraModalFooterActions(fn (ContactMessage $record) => [
                        static::replyAction($record),
                    ]),
                static::replyAction(),
                ActionGroup::make([
                    Action::make('markUnread')
                        ->label('Mark as unread')
                        ->icon(Heroicon::OutlinedEnvelope)
                        ->visible(fn (ContactMessage $record) => $record->isRead())
                        ->action(fn (ContactMessage $record) => $record->forceFill(['read_at' => null])->save()),
                    Action::make('markRead')
                        ->label('Mark as read')
                        ->icon(Heroicon::OutlinedEnvelopeOpen)
                        ->visible(fn (ContactMessage $record) => ! $record->isRead())
                        ->action(fn (ContactMessage $record) => $record->markAsRead()),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('markRead')
                        ->label('Mark as read')
                        ->icon(Heroicon::OutlinedEnvelopeOpen)
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => $records->each->markAsRead()),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /** Opens the user's email app with the reply pre-addressed. */
    protected static function replyAction(?ContactMessage $for = null): Action
    {
        return Action::make('reply')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('gray')
            ->url(function (?ContactMessage $record) use ($for) {
                $m = $for ?? $record;

                return 'mailto:'.rawurlencode($m->email).'?subject='.rawurlencode('Re: '.$m->subject);
            });
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('page');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageContactMessages::route('/'),
        ];
    }
}
