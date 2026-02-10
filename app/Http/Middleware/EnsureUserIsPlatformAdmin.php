<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsPlatformAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->isPlatformAdmin()) {
            // Better UX: Logout and redirect to login with error message
            Auth::logout();
            
            return redirect()->route('login')->withErrors([
                'email' => 'Acceso denegado. Solo para personal de Condolink.',
            ]);
        }

        return $next($request);
    }
}
