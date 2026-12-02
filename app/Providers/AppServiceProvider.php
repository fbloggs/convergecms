<?php

namespace App\Providers;

use App\View\Composers\GlobalComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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

        // Contact form: 5 messages a minute per visitor. Over the limit, send them back
        // to the form with a friendly error (and their input) instead of a bare 429 page.
        RateLimiter::for('contact', fn (Request $request) => Limit::perMinute(5)
            ->by($request->ip())
            ->response(fn () => redirect()->to(url()->previous().'#contact-form')
                ->withInput()
                ->withErrors(['throttle' => 'Too many messages in a short time — please wait a minute and try again.'])));
    }
}

