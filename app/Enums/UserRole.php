<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasLabel
{
    case SiteAdmin = 'site_admin';
    case ContentEditor = 'content_editor';

    public function label(): string
    {
        return match ($this) {
            self::SiteAdmin     => 'Site Admin',
            self::ContentEditor => 'Content Editor',
        };
    }

    public function canManageUsers(): bool
    {
        return $this === self::SiteAdmin;
    }

    public function canPublish(): bool
    {
        return $this === self::SiteAdmin;
    }

    public function getLabel(): string
    {
        return $this->label();
    }
}
