<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('auth', function (Request $request) {
            $identity = Str::lower((string) ($request->input('email') ?: $request->input('nis')));

            return Limit::perMinute(5)->by($request->ip().'|'.$identity);
        });

        RateLimiter::for('payments', function (Request $request) {
            return Limit::perMinute(10)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('payment-webhook', function (Request $request) {
            return Limit::perMinute(60)->by($request->ip());
        });

        // Di produksi (di belakang LiteSpeed/proxy), Laravel sering tidak
        // mendeteksi HTTPS sehingga asset()/url() menghasilkan link http://
        // → memicu "mixed content". Paksa semua URL pakai https.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
