<?php

namespace RkLabs\Installer\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Per-visitor limit for installer forms: "installer.throttle:10,license".
 *
 * Laravel's own "throttle" uses the app's default cache, which on a fresh upload is
 * often the database (no tables yet). This one always counts in the file cache, and
 * each bucket has its own counter so retrying one step never blocks another.
 */
class ThrottleInstaller
{
    public function handle(Request $request, Closure $next, string $perMinute = '30', string $bucket = 'step'): Response
    {
        $limiter = new RateLimiter(app('cache')->store('file'));
        $key = 'rklabs-installer|'.$bucket.'|'.$request->ip();

        if ($limiter->tooManyAttempts($key, (int) $perMinute)) {
            abort(429);
        }

        $limiter->hit($key, 60);

        return $next($request);
    }
}
