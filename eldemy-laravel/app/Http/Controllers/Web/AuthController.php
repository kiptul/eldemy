<?php

namespace App\Http\Controllers\Web;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function doLogin(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required'
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            if (!Auth::user()->canAccessWebDashboard()) {
                Auth::logout();
                return back()->withErrors(['email' => 'Akun peserta/siswa hanya bisa masuk lewat aplikasi.']);
            }

            if (Auth::user()->isAdmin()) {
                return redirect()->intended('/admin/dashboard');
            }

            if (Auth::user()->isGuru()) {
                return redirect()->intended('/guru/dashboard');
            }

            return redirect()->intended('/instructor/dashboard');
        }

        return back()->withErrors(['email' => 'Email atau Password salah.']);
    }
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
    public function redirectToProvider($provider)
    {
        return Socialite::driver($provider)->redirect();
    }

    public function handleProviderCallback($provider)
    {
        try {
            $socialUser = Socialite::driver($provider)->user();
        } catch (\Exception $e) {
            return redirect('/login')->withErrors(['email' => 'Gagal login menggunakan ' . ucfirst($provider)]);
        }

        $user = User::where('email', $socialUser->getEmail())->first();

        if (!$user || !$user->canAccessWebDashboard()) {
            return redirect('/login')->withErrors([
                'email' => 'Akun dashboard harus dibuat dan diaktifkan oleh admin.',
            ]);
        }

        $user->update(['google_id' => $socialUser->getId()]);

        Auth::login($user);
        request()->session()->regenerate();

        if ($user->isAdmin()) {
            return redirect()->intended('/admin/dashboard');
        }

        if ($user->isGuru()) {
            return redirect()->intended('/guru/dashboard');
        }

        return redirect()->intended('/instructor/dashboard');
    }

    public function setUsername(Request $request)
    {
        $request->validate([
            'username' => 'required|string|alpha_dash|max:50|unique:users,username'
        ], [
            'username.unique' => 'Username ini sudah dipakai, silakan pilih yang lain.',
            'username.alpha_dash' => 'Username hanya boleh berisi huruf, angka, strip (-), atau underscore (_).'
        ]);

        $user = Auth::user();

        $user->update([
            'username' => strtolower($request->username)
        ]);
        return back();
    }
}
