<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        if (Auth::user()->role !== User::ROLE_ADMIN) {
            return redirect('/login')->withErrors(['error' => 'Akses ditolak! Halaman ini khusus Admin.']);
        }

        return $next($request);
    }
}
