<?php

namespace App\View\Composers;

use App\Models\Menu;
use Illuminate\View\View;

class GlobalComposer
{
    public function compose(View $view): void
    {
        $view->with([
            'primaryNav' => Menu::where('handle', 'primary')
                ->with(['items' => fn ($q) => $q
                    ->whereNull('parent_id')
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->with(['page', 'children' => fn ($c) => $c
                        ->where('is_active', true)
                        ->orderBy('sort_order')
                        ->with('page'),
                    ]),
                ])
                ->first(),

            'footerNav' => Menu::where('handle', 'footer')
                ->with(['items' => fn ($q) => $q
                    ->whereNull('parent_id')
                    ->where('is_active', true)
                    ->orderBy('sort_order')
                    ->with('page'),
                ])
                ->first(),
        ]);
    }
}
