<?php

namespace App\Exceptions;

use App\Models\MediaAsset;
use RuntimeException;

class MediaInUseException extends RuntimeException
{
    /** @param  array<int, string>  $pages  titles of pages using the asset */
    public function __construct(public MediaAsset $asset, public array $pages)
    {
        parent::__construct("“{$asset->title}” is used on: ".implode(', ', $pages).'. Remove it from those pages first.');
    }
}
