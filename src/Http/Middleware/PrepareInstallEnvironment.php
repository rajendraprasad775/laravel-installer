<?php

namespace RkLabs\Installer\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use RkLabs\Installer\Support\InstallState;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs first in the "web" group, before sessions and cookies.
 *
 * A fresh upload has no .env: no APP_KEY and a database that may not exist yet, so
 * database sessions or cache would crash before the installer can even load. For the
 * installer (and the redirect to it) this switches to file sessions and cache, the sync
 * queue, and a temporary key derived from the install path.
 */
class PrepareInstallEnvironment
{
    public function handle(Request $request, Closure $next): Response
    {
        $state = app(InstallState::class);

        if ($this->isInstallerRequest($request) || ! $state->isInstalled()) {
            config([
                'session.driver' => 'file',
                'cache.default' => 'file',
                'queue.default' => 'sync',
            ]);
        }

        if (! is_string(config('app.key')) || config('app.key') === '') {
            config(['app.key' => 'base64:'.base64_encode(hash('sha256', 'rklabs-installer:'.base_path(), true))]);
        }

        return $next($request);
    }

    protected function isInstallerRequest(Request $request): bool
    {
        $prefix = trim((string) config('installer.route_prefix', 'install'), '/');

        return $request->is($prefix, $prefix.'/*');
    }
}
