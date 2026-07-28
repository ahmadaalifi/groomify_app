<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response|RedirectResponse
    {
        $user = $request->user();

        if (! $user || ! $user->isAdmin()) {
            return redirect()
                ->route('home')
                ->with('status', 'Halaman ini hanya bisa diakses admin barbershop.');
        }

        return $next($request);
    }
}
