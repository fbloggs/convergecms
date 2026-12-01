<?php

namespace App\Nova\Actions;

use App\Enums\PageStatus;
use App\Models\Page;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Actions\ActionFields;
use Laravel\Nova\Http\Requests\NovaRequest;

class PublishPage extends Action
{
    public $name = 'Publish';

    public function handle(ActionFields $fields, Collection $models): mixed
    {
        foreach ($models as $page) {
            /** @var Page $page */
            $page->update([
                'status'       => PageStatus::Published,
                'published_at' => $page->published_at ?? now(),
            ]);
        }

        return Action::message('Page(s) published.');
    }

    public function fields(NovaRequest $request): array
    {
        return [];
    }
}
