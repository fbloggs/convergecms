<?php

namespace App\Nova;

use App\Enums\MenuItemType;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Http\Requests\NovaRequest;

class MenuItem extends Resource
{
    public static $model = \App\Models\MenuItem::class;

    public static $title = 'title';

    public static $search = ['id', 'title'];

    public static $group = 'Navigation';

    public function fields(NovaRequest $request): array
    {
        return [
            ID::make()->sortable(),

            BelongsTo::make('Menu')
                ->sortable()
                ->rules('required'),

            BelongsTo::make('Parent Item', 'parent', MenuItem::class)
                ->nullable()
                ->searchable()
                ->hideFromIndex(),

            Text::make('Title')
                ->sortable()
                ->rules('required', 'max:255'),

            Select::make('Type')
                ->options(
                    collect(MenuItemType::cases())
                        ->mapWithKeys(fn($c) => [$c->value => $c->label()])
                        ->all()
                )
                ->default(MenuItemType::Page->value)
                ->displayUsing(fn($v) => $v instanceof MenuItemType ? $v->label() : $v)
                ->rules('required'),

            BelongsTo::make('Page')
                ->nullable()
                ->searchable()
                ->dependsOn('type', function (BelongsTo $field, NovaRequest $request, $formData) {
                    if (($formData->type ?? MenuItemType::Page->value) !== MenuItemType::Page->value) {
                        $field->hide();
                    }
                }),

            Text::make('URL', 'url')
                ->nullable()
                ->hideFromIndex()
                ->dependsOn('type', function (Text $field, NovaRequest $request, $formData) {
                    if (($formData->type ?? MenuItemType::Page->value) !== MenuItemType::Url->value) {
                        $field->hide();
                    }
                }),

            Select::make('Target')
                ->options([
                    '_self'  => 'Same window',
                    '_blank' => 'New window',
                ])
                ->default('_self')
                ->hideFromIndex(),

            Number::make('Sort Order', 'sort_order')
                ->default(0)
                ->min(0)
                ->hideFromIndex(),

            Text::make('CSS Class', 'css_class')
                ->nullable()
                ->hideFromIndex(),

            Boolean::make('Active', 'is_active')
                ->default(true),
        ];
    }
}
