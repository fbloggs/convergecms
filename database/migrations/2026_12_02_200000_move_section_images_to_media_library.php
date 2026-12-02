<?php

use App\Models\MediaAsset;
use App\Models\Page;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Page sections used to store a public-disk path ("sections/x.png") under
 * `background_image` / `image`. They now store a Media Library id under
 * `background_image_id` / `image_id`. This moves existing images into the
 * library; the original files under storage/app/public/sections are kept.
 */
return new class extends Migration
{
    /** old key => new key */
    protected const KEYS = ['background_image' => 'background_image_id', 'image' => 'image_id'];

    public function up(): void
    {
        $this->eachPage(function (Page $page, array $sections) {
            foreach ($sections as &$section) {
                $data = &$section['data'];

                foreach (self::KEYS as $old => $new) {
                    if (! array_key_exists($old, $data ?? [])) {
                        continue;
                    }

                    $path = $data[$old];
                    unset($data[$old]);

                    if (! is_string($path) || $path === '') {
                        $data[$new] = null;

                        continue;
                    }

                    if (! Storage::disk('public')->exists($path)) {
                        Log::warning("Section image missing, dropped: {$path} (page {$page->id})");
                        $data[$new] = null;

                        continue;
                    }

                    $label = $old === 'background_image' ? 'hero background' : ($data['heading'] ?? 'image');
                    $data[$new] = MediaAsset::importFile(
                        Storage::disk('public')->path($path),
                        "{$page->title} — {$label}",
                        basename($path), // matches the Portland importer's key, so re-imports reuse it
                        $data['image_alt'] ?? null,
                    )->getKey();
                }
            }

            return $sections;
        });
    }

    public function down(): void
    {
        $this->eachPage(function (Page $page, array $sections) {
            foreach ($sections as &$section) {
                $data = &$section['data'];

                foreach (self::KEYS as $old => $new) {
                    if (array_key_exists($new, $data ?? [])) {
                        $data[$old] = MediaAsset::with('media')->find($data[$new])?->file()?->getPathRelativeToRoot();
                        unset($data[$new]);
                    }
                }
            }

            return $sections;
        });
    }

    protected function eachPage(callable $transform): void
    {
        Page::withTrashed()->whereNotNull('sections')->each(function (Page $page) use ($transform) {
            $sections = $transform($page, $page->sections ?? []);

            if ($sections !== $page->sections) {
                $page->sections = $sections;
                $page->saveQuietly(); // data move, not an editorial change: no activity log / updated_by
            }
        });
    }
};
