<?php

namespace App\Providers;

use App\View\Composers\GlobalComposer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        // Inject primaryNav and footerNav into every layout/template view
        View::composer(
            ['layouts.*', 'layouts.partials.*', 'templates.*'],
            GlobalComposer::class
        );
    }
}

