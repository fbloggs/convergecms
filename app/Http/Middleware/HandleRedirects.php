<?php

namespace App\Http\Middleware;

use App\Models\Redirect;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class HandleRedirects
{
    public function handle(Request $request, Closure $next): Response
    {
        // Normalise to a leading-slash path without query string
        $path = '/' . ltrim($request->path(), '/');

        $redirect = Redirect::where('from_path', $path)
            ->where('is_active', true)
            ->first();

        if ($redirect) {
            return redirect($redirect->to_path, $redirect->type->value);
        }

        return $next($request);
    }
}
