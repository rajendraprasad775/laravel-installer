<?php

namespace RkLabs\Installer\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use RkLabs\Installer\License\LicenseManager;
use Symfony\Component\HttpFoundation\Response;

/**
 * Optional route middleware ("installer.licensed") for your admin area: when a
 * re-check has revoked the licence, admins are sent to the activation page.
 */
class RequireLicense
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app(LicenseManager::class)->isVerified()) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => __('installer::installer.license.required')], 403);
        }

        // Where to send admins when the licence is revoked. Defaults to the
        // package's activation page, but in "none" mode (no package routes) an
        // app sets installer.license.revoked_redirect to its own route/path.
        $target = (string) config('installer.license.revoked_redirect', '');

        if ($target !== '') {
            return redirect()->to(Route::has($target) ? route($target) : $target);
        }

        return redirect()->route(config('installer.route_name', 'installer.').'activate');
    }
}
