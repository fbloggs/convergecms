<?php

namespace App\Models;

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

    protected static function booted(): void
    {
        static::creating(function (MediaAsset $asset) {
            $asset->uploaded_by ??= auth()->id();
        });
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
