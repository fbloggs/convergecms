<?php

namespace App\Models;

use App\Enums\RedirectType;
use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    protected $fillable = ['from_path', 'to_path', 'type', 'is_active'];

    protected function casts(): array
    {
        return [
            'type'      => RedirectType::class,
            'is_active' => 'boolean',
        ];
    }
}
