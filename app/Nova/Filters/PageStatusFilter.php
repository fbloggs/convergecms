<?php

namespace App\Nova\Filters;

use App\Enums\PageStatus;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class PageStatusFilter extends Filter
{
    public $name = 'Status';

    public function apply(NovaRequest $request, Builder $query, mixed $value): Builder
    {
        return $query->where('status', $value);
    }

    public function options(NovaRequest $request): array
    {
        return collect(PageStatus::cases())
            ->mapWithKeys(fn($c) => [$c->label() => $c->value])
            ->all();
    }
}
