<?php

namespace App\Models;

use App\Exceptions\MediaInUseException;
use App\Support\ImageSanitizer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * An entry in the admin Media Library: one uploaded image plus its metadata.
 */
class MediaAsset extends Model implements HasMedia
{
    use InteractsWithMedia;

    /**
     * Raster formats only. SVG is deliberately excluded: it can carry
     * <script>, and files on the public disk are served from the site's own
     * origin, so a malicious SVG would be stored XSS against logged-in admins.
     */
    public const ACCEPTED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    /** Upload limit in kilobytes (keep below Livewire's 12 MB temp-upload cap). */
    public const MAX_KB = 10240;

    protected $fillable = ['title', 'alt_text', 'caption'];

    /** Keys in page-section data that hold a MediaAsset id. */
    public const SECTION_KEYS = ['background_image_id', 'image_id'];

    protected static function booted(): void
    {
        static::creating(function (MediaAsset $asset) {
            $asset->uploaded_by ??= auth()->id();
        });

        // Backstop for the admin UI: never let a live (or trashed, restorable)
        // page silently lose its image.
        static::deleting(function (MediaAsset $asset) {
            if ($pages = static::usage()[$asset->getKey()] ?? []) {
                throw new MediaInUseException($asset, $pages);
            }
        });
    }

    /**
     * Which pages (and components) use which assets, from page sections and
     * component designs.
     *
     * @return array<int, array<int, string>> asset id => page titles
     */
    public static function usage(): array
    {
        $map = [];

        Page::withTrashed()->whereNotNull('sections')->get(['id', 'title', 'sections'])
            ->each(function (Page $page) use (&$map) {
                foreach (static::idsIn($page->sections ?? []) as $id) {
                    $map[$id][$page->id] = $page->title;
                }
            });

        // Fixed images inside a component's design (Content → Components).
        DesignComponent::query()->get(['id', 'name', 'elements'])
            ->each(function (DesignComponent $component) use (&$map) {
                foreach (static::idsIn($component->elements ?? []) as $id) {
                    $map[$id]['component-'.$component->id] = "Component “{$component->name}”";
                }
            });

        return array_map(array_values(...), $map);
    }

    /** @return array<int, int> asset ids referenced anywhere in section data */
    public static function idsIn(array $data): array
    {
        $ids = [];

        array_walk_recursive($data, function ($value, $key) use (&$ids) {
            if (in_array($key, self::SECTION_KEYS, true) && is_numeric($value)) {
                $ids[] = (int) $value;
            }
        });

        return array_values(array_unique($ids));
    }

    /**
     * Adds a server-side image file to the library (for imports and data
     * migrations — not user uploads). Idempotent per $sourceKey, the file is
     * sanitised like an upload, and the source file is left untouched.
     */
    public static function importFile(string $path, string $title, string $sourceKey, ?string $altText = null): self
    {
        $existing = Media::query()
            ->where('model_type', (new static)->getMorphClass())
            ->where('collection_name', 'file')
            ->where('custom_properties->import_source', $sourceKey)
            ->first()?->model;

        if ($existing) {
            return $existing;
        }

        $copy = tempnam(sys_get_temp_dir(), 'media-import-');
        copy($path, $copy);
        app(ImageSanitizer::class)->sanitize($copy);

        $asset = static::create(['title' => $title, 'alt_text' => $altText]);
        $asset->addMedia($copy) // moves the sanitised temp copy
            ->usingFileName(basename($path))
            ->withCustomProperties(['import_source' => $sourceKey])
            ->toMediaCollection('file', 'public');

        return $asset;
    }

    /** Public URL for a section's image id, or null when unset/missing. */
    public static function urlFor(mixed $id, string $conversion = ''): ?string
    {
        if (! is_numeric($id)) {
            return null;
        }

        return static::with('media')->find($id)?->file()?->getUrl($conversion);
    }

    public function registerMediaCollections(): void
    {
        // acceptsMimeTypes is checked server-side by Spatie (finfo on the file
        // contents), independently of Filament's validation.
        $this->addMediaCollection('file')
            ->singleFile()
            ->acceptsMimeTypes(self::ACCEPTED_MIME_TYPES);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->fit(Fit::Crop, 300, 300)
            ->nonQueued();
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function file(): ?Media
    {
        return $this->getFirstMedia('file');
    }

    public function url(): ?string
    {
        return $this->file()?->getUrl();
    }
}
