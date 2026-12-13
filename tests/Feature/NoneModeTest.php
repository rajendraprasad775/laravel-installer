<?php

namespace RkLabs\Installer\Tests\Feature;

use Illuminate\Support\Facades\Route;
use RkLabs\Installer\Support\InstallState;
use RkLabs\Installer\Tests\TestCase;

class NoneModeTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('installer.ui', 'none');
    }

    public function test_none_mode_registers_no_installer_routes_but_keeps_services(): void
    {
        $this->assertFalse(Route::has('installer.index'));
        $this->assertFalse(Route::has('installer.requirements'));

        // The licence middleware alias stays, for the host app's own admin routes.
        $this->assertArrayHasKey('installer.licensed', $this->app['router']->getMiddleware());

        // The engine services still resolve, so the app can drive the install itself.
        $this->assertInstanceOf(
            InstallState::class,
            $this->app->make(InstallState::class),
        );
    }
}
