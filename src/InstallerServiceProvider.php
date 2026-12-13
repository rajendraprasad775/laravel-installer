<?php

namespace RkLabs\Installer;

use Illuminate\Contracts\Http\Kernel as KernelContract;
use Illuminate\Foundation\Http\Kernel as HttpKernel;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use RkLabs\Installer\Console\CheckUpdateCommand;
use RkLabs\Installer\Console\LicenseRecheckCommand;
use RkLabs\Installer\Console\MarkInstalledCommand;
use RkLabs\Installer\Console\StatusCommand;
use RkLabs\Installer\Contracts\CreatesAdmin;
use RkLabs\Installer\Http\Middleware\PrepareInstallEnvironment;
use RkLabs\Installer\Http\Middleware\RedirectIfNotInstalled;
use RkLabs\Installer\Http\Middleware\RequireLicense;
use RkLabs\Installer\License\LicenseManager;
use RkLabs\Installer\License\LicenseStore;
use RkLabs\Installer\Support\InstallState;
use RkLabs\Installer\Support\Requirements;
use RkLabs\Installer\Updates\UpdateChecker;

/**
 * Registers the installer: routes under /install, Blade views and translations
 * ("installer::"), the "web" middleware that makes a fresh upload work without .env,
 * the "installer.licensed" route middleware, the update-notice component and commands.
 */
class InstallerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/installer.php', 'installer');

        $this->app->singleton(LicenseStore::class);
        $this->app->singleton(LicenseManager::class);
        $this->app->singleton(Requirements::class);
        $this->app->singleton(InstallState::class);
        $this->app->singleton(UpdateChecker::class);

        $this->app->bind(CreatesAdmin::class, function ($app) {
            return $app->make((string) config('installer.admin.creator', Admin\ModelAdminCreator::class));
        });
    }

    public function boot(Router $router): void
    {
        $this->loadTranslationsFrom(__DIR__.'/../resources/lang', 'installer');

        // In "none" mode the host app owns the routes, views and the redirect to the
        // installer, and only uses the package's services. We still register the
        // licence middleware, the Blade component, commands and publishes below.
        $headless = config('installer.ui') === 'none';

        if (! $headless) {
            $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
            $this->loadViewsFrom(__DIR__.'/../resources/views', 'installer');

            // Before sessions and cookies, so a site without .env can still load the installer.
            // Registered on the HTTP kernel: it copies its groups onto the router when it is
            // built, which can happen after this provider boots and would drop them otherwise.
            $addToWeb = function (HttpKernel $kernel): void {
                $kernel->prependMiddlewareToGroup('web', PrepareInstallEnvironment::class);
                $kernel->appendMiddlewareToGroup('web', RedirectIfNotInstalled::class);
            };

            if ($this->app->resolved(KernelContract::class)) {
                $addToWeb($this->app->make(KernelContract::class));
            } else {
                $this->app->afterResolving(HttpKernel::class, $addToWeb);
            }
        }

        $router->aliasMiddleware('installer.licensed', RequireLicense::class);

        // <x-installer::update-notice />
        Blade::componentNamespace('RkLabs\\Installer\\View\\Components', 'installer');

        if ($this->app->runningInConsole()) {
            $this->commands([
                StatusCommand::class,
                LicenseRecheckCommand::class,
                CheckUpdateCommand::class,
                MarkInstalledCommand::class,
            ]);

            $this->publishes([__DIR__.'/../config/installer.php' => config_path('installer.php')], 'installer-config');
            $this->publishes([__DIR__.'/../resources/views' => resource_path('views/vendor/installer')], 'installer-views');
            $this->publishes([__DIR__.'/../resources/lang' => $this->app->langPath('vendor/installer')], 'installer-lang');
        }
    }
}
