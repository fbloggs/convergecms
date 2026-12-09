<?php

use App\Http\Middleware\EnsureCmsUser;
use App\Http\Middleware\SanitizeUploadedImages;

/*
 * Only the keys overridden here; everything else falls back to Livewire's
 * vendor config (top-level keys are merged).
 */
return [

    /*
    | Temporary file uploads (used by every Filament FileUpload / RichEditor).
    |
    | Hardened defaults:
    |  - middleware: the upload URL is signed, but any Livewire component can
    |    mint one — including the public /admin/login page — so we also
    |    require a logged-in Site Admin or Content Editor.
    |  - rules: the CMS only ever accepts raster images, so reject anything
    |    else (sniffed from content, not the client-supplied name/type) before
    |    it is even written to the temp directory.
    |  - SanitizeUploadedImages re-encodes every image before it is stored,
    |    stripping EXIF/GPS and any payload hidden in the file.
    |  - preview_mimes: no SVG, so a temp preview can never render script.
    */
    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        'rules' => [
            'required',
            'file',
            'max:12288',
            'mimetypes:image/jpeg,image/png,image/gif,image/webp',
        ],
        'directory' => null,
        'middleware' => ['throttle:60,1', EnsureCmsUser::class, SanitizeUploadedImages::class],
        'preview_mimes' => ['png', 'gif', 'jpg', 'jpeg', 'webp'],
        'max_upload_time' => 5,
        'cleanup' => true,
    ],

    /*
    | Payload limits (Livewire's protection against oversized requests).
    | Same as Livewire's defaults except max_nesting_depth: rich text in the page
    | builder sits deep in the form (page → section → card → slot → TipTap lists,
    | list items, links …), e.g.
    |   data.sections.{id}.data.cards.{id}.slots.{key}.body.content.0.content.0
    |     .content.0.content.0.marks.0.attrs.href   (22 levels)
    | Livewire's default of 10 broke saving cards with text (HTTP 500). The 1 MB
    | max_size still bounds every request.
    */
    'payload' => [
        'max_size' => 1024 * 1024,
        'max_nesting_depth' => 32,
        'max_calls' => 50,
        'max_components' => 200,
    ],

];
