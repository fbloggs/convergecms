<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum MenuItemType: string implements HasLabel
{
    case Page = 'page';
    case Url  = 'url';

    public function label(): string
    {
        return match ($this) {
            self::Page => 'Page',
            self::Url  => 'Custom URL',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
