<?php

namespace App\Nova;

use Laravel\Nova\Fields\HasMany;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

class Menu extends Resource
{
    public static $model = \App\Models\Menu::class;

    public static $title = 'name';

    public static $search = ['id', 'name', 'handle'];

    public static $group = 'Navigation';

    public function fields(NovaRequest $request): array
    {
        return [
            ID::make()->sortable(),

            Text::make('Name')
                ->sortable()
                ->rules('required', 'max:255'),

            Text::make('Handle')
                ->sortable()
                ->rules('required', 'max:100', 'regex:/^[a-z0-9_-]+$/')
                ->creationRules('unique:menus,handle')
                ->updateRules('unique:menus,handle,{{resourceId}}')
                ->help('Lowercase slug used in code, e.g. <code>primary</code>, <code>footer</code>.'),

            HasMany::make('Items', 'allItems', MenuItem::class),
        ];
    }
}
