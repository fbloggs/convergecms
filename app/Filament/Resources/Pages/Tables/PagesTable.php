<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Models\Page;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        $isAdmin = fn () => (bool) auth()->user()?->isSiteAdmin();

        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Page $record) => $record->is_homepage ? '/' : '/'.$record->slug),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('template')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),
                IconColumn::make('is_homepage')
                    ->label('Home')
                    ->boolean()
                    ->trueIcon(Heroicon::OutlinedHome)
                    ->falseIcon(null),
                TextColumn::make('parent.title')
                    ->label('Parent')
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('sort_order')
                    ->label('Order')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('published_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(PageStatus::class),
                SelectFilter::make('template')->options(PageTemplate::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make([
                    Action::make('publish')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->visible(fn (Page $record) => $isAdmin() && $record->status !== PageStatus::Published)
                        ->action(fn (Page $record) => static::publish(collect([$record]))),
                    Action::make('unpublish')
                        ->label('Set to draft')
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->color('gray')
                        ->visible(fn (Page $record) => $isAdmin() && $record->status !== PageStatus::Draft)
                        ->action(fn (Page $record) => static::unpublish(collect([$record]))),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('publish')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->visible($isAdmin)
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => static::publish($records)),
                    BulkAction::make('unpublish')
                        ->label('Set to draft')
                        ->icon(Heroicon::OutlinedPencilSquare)
                        ->visible($isAdmin)
                        ->requiresConfirmation()
                        ->deselectRecordsAfterCompletion()
                        ->action(fn (Collection $records) => static::unpublish($records)),
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }

    protected static function publish(Collection $pages): void
    {
        $pages->each(fn (Page $page) => $page->update([
            'status'       => PageStatus::Published,
            'published_at' => $page->published_at ?? now(),
        ]));

        Notification::make()->title('Page(s) published.')->success()->send();
    }

    protected static function unpublish(Collection $pages): void
    {
        $pages->each(fn (Page $page) => $page->update(['status' => PageStatus::Draft]));

        Notification::make()->title('Page(s) set to draft.')->success()->send();
    }
}
