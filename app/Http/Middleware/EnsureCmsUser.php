<?php

namespace App\Http\Middleware;

use Closure;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets the request through only for a logged-in Site Admin or Content Editor.
 *
 * Applied to Livewire's temporary-upload endpoint: its signed URL can be
 * obtained from any Filament component, including the public login page, so
 * the signature alone would let anonymous visitors write files to the server.
 */
class EnsureCmsUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user && $user->canAccessPanel(Filament::getPanel('admin')), 403);

        return $next($request);
    }
}
