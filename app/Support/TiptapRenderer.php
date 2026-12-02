<?php

namespace App\Support;

use Filament\Forms\Components\RichEditor\RichContentRenderer;

/**
 * Converts a page's TipTap/ProseMirror JSON document to safe HTML for the public site.
 *
 * Uses Filament's renderer, so everything the admin rich editor can produce
 * (tables, text alignment, uploaded images, sub/superscript, ...) is rendered
 * the same way it was edited. Output is sanitized.
 */
class TiptapRenderer
{
    public static function toHtml(array|string|null $doc): string
    {
        if (blank($doc)) {
            return '';
        }

        return RichContentRenderer::make($doc)
            ->fileAttachmentsDisk('public')
            ->fileAttachmentsVisibility('public')
            ->toHtml();
    }
}
