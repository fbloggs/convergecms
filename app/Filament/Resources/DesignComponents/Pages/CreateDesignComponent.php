<?php

namespace App\Filament\Resources\DesignComponents\Pages;

use App\Filament\Resources\DesignComponents\DesignComponentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDesignComponent extends CreateRecord
{
    protected static string $resource = DesignComponentResource::class;

    public static bool $formActionsAreSticky = true;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
