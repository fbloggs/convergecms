<?php

namespace App\Filament\Resources\DesignComponents\Pages;

use App\Filament\Resources\DesignComponents\DesignComponentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListDesignComponents extends ListRecords
{
    protected static string $resource = DesignComponentResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
