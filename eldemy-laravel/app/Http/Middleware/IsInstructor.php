<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class IsInstructor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        if (!in_array(Auth::user()->role, [User::ROLE_INSTRUKTUR, User::ROLE_ADMIN], true)) {
            Auth::logout();
            return redirect('/login')->withErrors(['error' => 'Akses ditolak! Halaman ini khusus Instruktur/Admin.']);
        }

        return $next($request);
    }
}
