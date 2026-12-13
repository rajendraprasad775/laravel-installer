<?php

namespace RkLabs\Installer\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use RkLabs\Installer\Support\InstallState;
use Symfony\Component\HttpFoundation\Response;

/**
 * Until the app is installed, sends every web page to the installer
 * (except the paths in config('installer.except')).
 */
class RedirectIfNotInstalled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('installer.redirect_if_not_installed', true) || app(InstallState::class)->isInstalled()) {
            return $next($request);
        }

        $prefix = trim((string) config('installer.route_prefix', 'install'), '/');

        if ($request->is($prefix, $prefix.'/*') || $request->is(...(array) config('installer.except', []))) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => __('installer::installer.not_installed')], 503);
        }

        return redirect()->to('/'.$prefix);
    }
}
