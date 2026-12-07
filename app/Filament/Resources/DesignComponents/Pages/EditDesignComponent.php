<?php

namespace App\Filament\Resources\DesignComponents\Pages;

use App\Exceptions\ComponentInUseException;
use App\Filament\Resources\DesignComponents\DesignComponentResource;
use App\Models\DesignComponent;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditDesignComponent extends EditRecord
{
    protected static string $resource = DesignComponentResource::class;

    public static bool $formActionsAreSticky = true;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()->before(function (DeleteAction $action, DesignComponent $record) {
                if ($pages = DesignComponent::usage()[$record->getKey()] ?? []) {
                    Notification::make()->danger()->title('Component is in use')
                        ->body((new ComponentInUseException($record, $pages))->getMessage())
                        ->persistent()->send();
                    $action->cancel();
                }
            }),
        ];
    }
}
