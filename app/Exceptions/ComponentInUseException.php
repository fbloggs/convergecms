<?php

namespace App\Exceptions;

use App\Models\DesignComponent;
use RuntimeException;

class ComponentInUseException extends RuntimeException
{
    /** @param  array<int, string>  $pages  titles of pages using the component */
    public function __construct(public DesignComponent $component, public array $pages)
    {
        parent::__construct("“{$component->name}” is used on: ".implode(', ', $pages).'. Remove it from those pages first.');
    }
}
