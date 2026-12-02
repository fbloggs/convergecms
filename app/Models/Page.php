<?php

namespace App\Models;

use App\Enums\PageStatus;
use App\Enums\PageTemplate;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;

class Page extends Model implements HasMedia
{
    use HasSlug, InteractsWithMedia, LogsActivity, SoftDeletes;

    protected $fillable = [
        'title', 'slug', 'template', 'status', 'excerpt', 'content', 'sections',
        'parent_id', 'sort_order', 'is_homepage', 'published_at',
        'created_by', 'updated_by',
        'meta_title', 'meta_description', 'meta_keywords',
        'og_title', 'og_description', 'robots', 'canonical_url', 'schema_markup',
    ];

    protected function casts(): array
    {
        return [
            'status'       => PageStatus::class,
            'template'     => PageTemplate::class,
            'content'      => 'array',
            'sections'     => 'array',
            'schema_markup' => 'array',
            'is_homepage'  => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Page $page) {
            if (auth()->check()) {
                $page->created_by ??= auth()->id();
                $page->updated_by ??= auth()->id();
            }
        });

        static::updating(function (Page $page) {
            if (auth()->check()) {
                $page->updated_by = auth()->id();
            }
        });

        // Backstop for the admin form: Content Editors may create drafts and edit
        // content, but never change publishing state.
        static::saving(function (Page $page) {
            if (! auth()->user()?->isContentEditor()) {
                return;
            }

            $changesPublishing = $page->exists
                ? $page->isDirty(['status', 'published_at', 'is_homepage'])
                : ($page->status ?? PageStatus::Draft) !== PageStatus::Draft || $page->is_homepage;

            if ($changesPublishing) {
                throw new AuthorizationException('Only a Site Admin can publish, unpublish or schedule pages.');
            }
        });
    }

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('title')
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('og_image')->singleFile();
        $this->addMediaCollection('hero_image')->singleFile();
    }

    // Relationships

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Page::class, 'parent_id')->orderBy('sort_order');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function menuItems(): HasMany
    {
        return $this->hasMany(MenuItem::class);
    }

    // Scopes

    public function scopePublished($query)
    {
        return $query->where('status', PageStatus::Published)
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    public function scopeHomepage($query)
    {
        return $query->where('is_homepage', true);
    }

    // Helpers

    public function isPublished(): bool
    {
        return $this->status === PageStatus::Published
            && ($this->published_at === null || $this->published_at->isPast());
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
