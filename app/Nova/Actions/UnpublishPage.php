<?php

namespace App\Nova\Actions;

use App\Enums\PageStatus;
use App\Models\Page;
use Illuminate\Support\Collection;
use Laravel\Nova\Actions\Action;
use Laravel\Nova\Actions\ActionFields;
use Laravel\Nova\Http\Requests\NovaRequest;

class UnpublishPage extends Action
{
    public $name = 'Set to Draft';

    public function handle(ActionFields $fields, Collection $models): mixed
    {
        foreach ($models as $page) {
            /** @var Page $page */
            $page->update(['status' => PageStatus::Draft]);
        }

        return Action::message('Page(s) set to draft.');
    }

    public function fields(NovaRequest $request): array
    {
        return [];
    }
}
