<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperadmin
{
    /**
     * Allow access only to authenticated web users with the superadmin role.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if (!$user || $user->role !== 'superadmin') {
            abort(403, 'Akses ditolak. Hanya Superadmin yang dapat mengelola akun user.');
        }

        return $next($request);
    }
}
