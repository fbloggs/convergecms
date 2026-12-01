<?php

namespace App\Nova;

use App\Enums\RedirectType;
use BackedEnum;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

class Redirect extends Resource
{
    public static $model = \App\Models\Redirect::class;

    public static $title = 'from_path';

    public static $search = ['id', 'from_path', 'to_path'];

    public static $group = 'SEO';

    public function fields(NovaRequest $request): array
    {
        return [
            ID::make()->sortable(),

            Text::make('From Path', 'from_path')
                ->sortable()
                ->rules('required', 'max:255', 'regex:/^\//')
                ->creationRules('unique:redirects,from_path')
                ->updateRules('unique:redirects,from_path,{{resourceId}}')
                ->help('Must start with /  e.g. <code>/old-page</code>'),

            Text::make('To Path', 'to_path')
                ->sortable()
                ->rules('required', 'max:255'),

            Badge::make('Type')
                ->map([
                    '301' => 'info',
                    '302' => 'warning',
                ])
                ->resolveUsing(fn($v) => $v instanceof BackedEnum ? (string) $v->value : (string) $v)
                ->exceptOnForms(),

            Select::make('Type')
                ->options(
                    collect(RedirectType::cases())
                        ->mapWithKeys(fn($c) => [$c->value => $c->label()])
                        ->all()
                )
                ->default(RedirectType::Permanent->value)
                ->displayUsing(fn($v) => $v instanceof RedirectType ? $v->label() : $v)
                ->onlyOnForms(),

            Boolean::make('Active', 'is_active')
                ->default(true),
        ];
    }
}
