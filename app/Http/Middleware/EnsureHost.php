<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only lets through browsers that signed in with HOST_PASSWORD.
 */
class EnsureHost
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->get('is_host')) {
            return redirect()->route('host.login');
        }

        return $next($request);
    }
}
