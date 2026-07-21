<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class IsGuru
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        if (!in_array(Auth::user()->role, [User::ROLE_GURU, User::ROLE_ADMIN], true)) {
            return redirect('/login')->withErrors(['error' => 'Akses ditolak! Halaman ini khusus Guru.']);
        }

        return $next($request);
    }
}
