<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenantExists extends Middleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check() && ! auth()->user()->tienda_id) {
            auth()->logout();

            return redirect('/login')->with('error', 'Usuario sin tenant asignado');
        }

        return $next($request);
    }
}
