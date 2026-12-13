<?php

namespace RkLabs\Installer\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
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

        return redirect()->route(config('installer.route_name', 'installer.').'activate');
    }
}
