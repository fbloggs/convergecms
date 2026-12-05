<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    /** Pages with many sections are long: keep Save in view at the bottom of the screen. */
    public static bool $formActionsAreSticky = true;
}
