<?php

namespace RkLabs\Installer\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use RkLabs\Installer\Support\InstallState;
use Symfony\Component\HttpFoundation\Response;

/**
 * Closes the installer once the app is installed.
 *
 * One exception: the "finish" page, shown once on the redirect that follows the last
 * step (a one-time session flag), so the buyer sees the success screen.
 */
class InstallerOpen
{
    public const JUST_FINISHED = 'rklabs_installer_just_finished';

    public function handle(Request $request, Closure $next): Response
    {
        if (! app(InstallState::class)->isInstalled()) {
            return $next($request);
        }

        $finishRoute = config('installer.route_name', 'installer.').'finish';

        if ($request->isMethod('GET') && $request->routeIs($finishRoute)
            && $request->hasSession() && $request->session()->get(self::JUST_FINISHED) === true) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => __('installer::installer.already_installed')], 403);
        }

        return redirect()->to((string) config('installer.redirect_after_install', '/login'));
    }
}
