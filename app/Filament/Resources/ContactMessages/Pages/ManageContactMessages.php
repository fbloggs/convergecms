<?php

namespace App\Filament\Resources\ContactMessages\Pages;

use App\Filament\Resources\ContactMessages\ContactMessageResource;
use Filament\Resources\Pages\ManageRecords;

class ManageContactMessages extends ManageRecords
{
    protected static string $resource = ContactMessageResource::class;

    protected ?string $subheading = 'Messages sent through the contact form on the website.';

    protected function getHeaderActions(): array
    {
        return []; // Messages only arrive from the website.
    }
}
