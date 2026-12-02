<?php

namespace App\Http\Middleware;

use App\Models\MediaAsset;
use App\Support\ImageSanitizer;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Strips metadata (EXIF/GPS etc.) from every image sent to Livewire's
 * temporary-upload endpoint, before Livewire stores it. All admin uploads —
 * Media Library, page-section images, rich-text attachments — pass through
 * this endpoint, so no file reaches storage with its original metadata.
 *
 * Runs after EnsureCmsUser, so anonymous requests never get as far as
 * decoding an image.
 */
class SanitizeUploadedImages
{
    public function __construct(protected ImageSanitizer $sanitizer) {}

    public function handle(Request $request, Closure $next): Response
    {
        foreach (Arr::flatten($request->allFiles()) as $file) {
            // Non-images and broken uploads are left for Livewire's validator to reject.
            if (! $file instanceof UploadedFile || ! $file->isValid()
                || ! in_array($file->getMimeType(), MediaAsset::ACCEPTED_MIME_TYPES, true)) {
                continue;
            }

            try {
                $this->sanitizer->sanitize($file->getRealPath());
            } catch (RuntimeException $e) {
                // Same shape as Livewire's own validation failures on this endpoint.
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => ['files' => [$e->getMessage()]],
                ], 422);
            }
        }

        return $next($request);
    }
}
