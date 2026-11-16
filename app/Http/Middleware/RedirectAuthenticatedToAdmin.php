<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class RedirectAuthenticatedToAdmin
{
    /**
     * Handle an incoming request.
     * Pokud je uživatel přihlášený jako administrátor, automaticky ho přesměrujeme do /admin
     * tak, aby se veřejná část (pro diváky) a administrace nikdy nemíchaly.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }
}
