<?php

namespace App\Filament\Resources\Pages\Actions;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Support\Ai\AiException;
use App\Support\Ai\ClaudeClient;
use App\Support\Ai\PageDrafter;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\RateLimiter;

/**
 * "Draft with AI" on the Pages list: describe a page, Claude writes it, and it is
 * saved as a new draft using the Sections template, ready to review and edit.
 */
class DraftWithAiAction
{
    public static function make(): Action
    {
        return Action::make('draftWithAi')
            ->label('Draft with AI')
            ->icon(Heroicon::OutlinedSparkles)
            ->color('gray')
            ->visible(fn () => app(ClaudeClient::class)->configured() && auth()->user()?->can('create', Page::class))
            ->modalHeading('Draft a page with AI')
            ->modalDescription('Describe the page and what it should say. Claude writes a first draft from the page-builder sections, saved as a draft for you to review. Facts it doesn’t know, like addresses and times, are left as [placeholders]. This takes about half a minute.')
            ->modalSubmitActionLabel('Write draft')
            ->modalWidth('2xl')
            ->schema([
                Textarea::make('description')
                    ->label('What should the page contain?')
                    ->placeholder('e.g. A front page for our church with a welcome, a short introduction to who we are, Sunday service times in person and on Zoom, and a way to get in touch. Services are Sundays at 10 AM at 123 Main Street.')
                    ->rows(6)
                    ->required()
                    ->minLength(10)
                    ->maxLength(3000)
                    ->autofocus(),
            ])
            ->action(function (array $data, Action $action) {
                $key = 'ai-draft:'.auth()->id();
                $perHour = max(1, (int) config('services.anthropic.drafts_per_hour'));

                if (RateLimiter::tooManyAttempts($key, $perHour)) {
                    Notification::make()
                        ->title('Too many AI drafts')
                        ->body('You can draft '.$perHour.' pages an hour. Try again in '.ceil(RateLimiter::availableIn($key) / 60).' minutes.')
                        ->danger()
                        ->send();
                    $action->halt();
                }

                RateLimiter::hit($key, 3600);
                set_time_limit(180);

                try {
                    $draft = app(PageDrafter::class)->draft($data['description']);
                } catch (AiException $e) {
                    Notification::make()->title('No draft written')->body($e->getMessage())->danger()->send();
                    $action->halt();
                }

                $page = Page::create([
                    'title' => $draft['title'],
                    'meta_description' => $draft['meta_description'],
                    'template' => PageTemplate::Sections,
                    'status' => PageStatus::Draft,
                    'sections' => $draft['sections'],
                ]);

                activity()->performedOn($page)->causedBy(auth()->user())
                    ->withProperties(['description' => $data['description']])
                    ->log('drafted with AI');

                Notification::make()
                    ->title('Draft written')
                    ->body('Check the text, fill in the [placeholders] and choose images before publishing.')
                    ->success()
                    ->send();

                $action->redirect(PageResource::getUrl('edit', ['record' => $page]));
            });
    }
}
