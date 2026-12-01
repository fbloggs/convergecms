<?php

namespace App\Models;

use App\Enums\MenuItemType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MenuItem extends Model
{
    protected $fillable = [
        'menu_id', 'parent_id', 'title', 'type', 'page_id',
        'url', 'target', 'sort_order', 'css_class', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type'      => MenuItemType::class,
            'is_active' => 'boolean',
        ];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(MenuItem::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(MenuItem::class, 'parent_id')
            ->where('is_active', true)
            ->orderBy('sort_order');
    }

    /** Returns the resolved href for this item regardless of type. */
    public function resolvedUrl(): string
    {
        if ($this->type === MenuItemType::Page && $this->page) {
            $slug = $this->page->slug;
            return $this->page->is_homepage ? '/' : "/{$slug}";
        }

        return $this->url ?? '#';
    }
}
