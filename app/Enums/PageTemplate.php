<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PageTemplate: string implements HasLabel
{
    case Default   = 'default';
    case FullWidth = 'full_width';
    case Landing   = 'landing';
    case Sidebar   = 'sidebar';

    public function label(): string
    {
        return match ($this) {
            self::Default   => 'Default',
            self::FullWidth => 'Full Width',
            self::Landing   => 'Landing Page',
            self::Sidebar   => 'With Sidebar',
        };
    }

    public function view(): string
    {
        return match ($this) {
            self::Default   => 'templates.default',
            self::FullWidth => 'templates.full-width',
            self::Landing   => 'templates.landing',
            self::Sidebar   => 'templates.sidebar',
        };
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
