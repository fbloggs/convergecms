<?php

namespace App\Enums;

enum MenuItemType: string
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
}
