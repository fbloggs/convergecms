<?php

namespace App\Nova;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use App\Nova\Actions\PublishPage;
use App\Nova\Actions\UnpublishPage;
use App\Nova\Filters\PageStatusFilter;
use App\Nova\Filters\PageTemplateFilter;
use BackedEnum;
use App\Nova\Fields\TiptapField;
use Laravel\Nova\Fields\Badge;
use Laravel\Nova\Fields\BelongsTo;
use Laravel\Nova\Fields\Boolean;
use Laravel\Nova\Fields\Code;
use Laravel\Nova\Fields\DateTime;
use Laravel\Nova\Fields\ID;
use Laravel\Nova\Fields\Number;
use Laravel\Nova\Fields\Select;
use Laravel\Nova\Fields\Text;
use Laravel\Nova\Fields\Textarea;
use Laravel\Nova\Http\Requests\NovaRequest;
use Laravel\Nova\Panel;

class Page extends Resource
{
    public static $model = \App\Models\Page::class;

    public static $title = 'title';

    public static $search = ['id', 'title', 'slug'];

    public static $group = 'Content';

    public function fields(NovaRequest $request): array
    {
        return [
            ID::make()->sortable(),

            Text::make('Title')
                ->sortable()
                ->rules('required', 'max:255'),

            Text::make('Slug')
                ->hideFromIndex()
                ->creationRules('unique:pages,slug')
                ->updateRules('unique:pages,slug,{{resourceId}}')
                ->help('Auto-generated from title. Changing this slug breaks existing links.'),

            // Status: badge on index/detail, select on forms
            Badge::make('Status')
                ->map([
                    PageStatus::Draft->value     => 'warning',
                    PageStatus::Published->value => 'success',
                    PageStatus::Scheduled->value => 'info',
                ])
                ->resolveUsing(fn($v) => $v instanceof BackedEnum ? $v->value : $v)
                ->exceptOnForms(),

            Select::make('Status')
                ->options(function () use ($request) {
                    if ($request->user()->isSiteAdmin()) {
                        return collect(PageStatus::cases())
                            ->mapWithKeys(fn($c) => [$c->value => $c->label()])
                            ->all();
                    }
                    // Content Editors may only save as draft
                    return [PageStatus::Draft->value => PageStatus::Draft->label()];
                })
                ->default(PageStatus::Draft->value)
                ->displayUsing(fn($v) => $v instanceof PageStatus ? $v->label() : $v)
                ->onlyOnForms(),

            Select::make('Template')
                ->options(
                    collect(PageTemplate::cases())
                        ->mapWithKeys(fn($c) => [$c->value => $c->label()])
                        ->all()
                )
                ->default(PageTemplate::Default->value)
                ->displayUsing(fn($v) => $v instanceof PageTemplate ? $v->label() : $v)
                ->hideFromIndex(),

            Boolean::make('Homepage', 'is_homepage')
                ->canSee(fn($r) => $r->user()->isSiteAdmin())
                ->hideFromIndex(),

            BelongsTo::make('Parent Page', 'parent', Page::class)
                ->nullable()
                ->searchable()
                ->hideFromIndex(),

            Number::make('Sort Order', 'sort_order')
                ->default(0)
                ->min(0)
                ->hideFromIndex(),

            Textarea::make('Excerpt')
                ->rows(3)
                ->nullable()
                ->hideFromIndex(),

            TiptapField::make('Content')
                ->nullable()
                ->hideFromIndex()
                ->withMeta(['fullWidthContent' => true]),

            DateTime::make('Publish Date', 'published_at')
                ->nullable()
                ->hideFromIndex()
                ->canSee(fn($r) => $r->user()->isSiteAdmin()),

            // Authorship — read-only, detail view only
            Text::make('Created By', fn() => optional($this->creator)->name)
                ->onlyOnDetail(),

            Text::make('Last Updated By', fn() => optional($this->editor)->name)
                ->onlyOnDetail(),

            Panel::make('SEO', $this->seoFields()),
        ];
    }

    protected function seoFields(): array
    {
        return [
            Text::make('Meta Title', 'meta_title')
                ->nullable()
                ->hideFromIndex()
                ->help('Defaults to page title if blank.'),

            Textarea::make('Meta Description', 'meta_description')
                ->rows(2)
                ->nullable()
                ->hideFromIndex()
                ->help('Keep under 160 characters for best results.'),

            Text::make('Meta Keywords', 'meta_keywords')
                ->nullable()
                ->hideFromIndex(),

            Text::make('OG Title', 'og_title')
                ->nullable()
                ->hideFromIndex(),

            Text::make('OG Description', 'og_description')
                ->nullable()
                ->hideFromIndex(),

            Select::make('Robots')
                ->options([
                    'index,follow'     => 'Index, Follow (default)',
                    'noindex,follow'   => 'No Index, Follow',
                    'index,nofollow'   => 'Index, No Follow',
                    'noindex,nofollow' => 'No Index, No Follow',
                ])
                ->default('index,follow')
                ->hideFromIndex(),

            Text::make('Canonical URL', 'canonical_url')
                ->nullable()
                ->hideFromIndex(),

            Code::make('Schema Markup', 'schema_markup')
                ->language('json')
                ->nullable()
                ->hideFromIndex()
                ->resolveUsing(fn($v) => is_array($v) ? json_encode($v, JSON_PRETTY_PRINT) : $v)
                ->fillUsing(function ($request, $model, $attribute) {
                    $model->$attribute = $request->$attribute
                        ? json_decode($request->$attribute, true)
                        : null;
                })
                ->help('JSON-LD structured data.'),
        ];
    }

    public function filters(NovaRequest $request): array
    {
        return [
            new PageStatusFilter,
            new PageTemplateFilter,
        ];
    }

    public function actions(NovaRequest $request): array
    {
        return [
            PublishPage::make()
                ->canSee(fn($r) => $r->user()->isSiteAdmin())
                ->canRun(fn($r, $m) => $r->user()->isSiteAdmin()),

            UnpublishPage::make()
                ->canSee(fn($r) => $r->user()->isSiteAdmin())
                ->canRun(fn($r, $m) => $r->user()->isSiteAdmin()),
        ];
    }
}
