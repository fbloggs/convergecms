<?php

namespace App\Nova\Filters;

use App\Enums\PageTemplate;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Laravel\Nova\Filters\Filter;
use Laravel\Nova\Http\Requests\NovaRequest;

class PageTemplateFilter extends Filter
{
    public $name = 'Template';

    public function apply(NovaRequest $request, Builder $query, mixed $value): Builder
    {
        return $query->where('template', $value);
    }

    public function options(NovaRequest $request): array
    {
        return collect(PageTemplate::cases())
            ->mapWithKeys(fn($c) => [$c->label() => $c->value])
            ->all();
    }
}
