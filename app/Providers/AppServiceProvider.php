<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('auth-login', function (Request $request): array {
            $email = Str::lower(trim((string) $request->input('email')));
            $ipAddress = $request->ip() ?? 'unknown';
            $identityKey = hash_hmac(
                'sha256',
                $email."\0".$ipAddress,
                (string) config('app.key'),
            );

            return [
                Limit::perMinute((int) config('auth_tokens.login.rate_limit_per_ip'))
                    ->by('ip:'.$ipAddress),
                Limit::perMinute((int) config('auth_tokens.login.rate_limit_per_identity_ip'))
                    ->by('identity:'.$identityKey),
            ];
        });

        RateLimiter::for('auth-refresh', function (Request $request): array {
            return [
                Limit::perMinute(30)->by('refresh:'.($request->ip() ?? 'unknown')),
            ];
        });
    }
}
