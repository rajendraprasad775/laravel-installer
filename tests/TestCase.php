<?php

namespace RkLabs\Installer\Tests;

use Inertia\ServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use RkLabs\Installer\InstallerServiceProvider;

abstract class TestCase extends Orchestra
{
    protected string $tmp;

    protected function setUp(): void
    {
        $this->tmp = sys_get_temp_dir().'/rklabs-installer-'.uniqid();
        mkdir($this->tmp, 0755, true);

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        foreach (glob($this->tmp.'/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($this->tmp);
    }

    protected function getPackageProviders($app): array
    {
        $providers = [InstallerServiceProvider::class];

        if (class_exists(ServiceProvider::class)) {
            $providers[] = ServiceProvider::class;
        }

        return $providers;
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('installer.lock_file', $this->tmp.'/installed');
        $app['config']->set('installer.license.storage', $this->tmp.'/license.json');
        $app['config']->set('installer.license.dev_code_file', $this->tmp.'/dev-code');
        $app['config']->set('installer.license.verify_url', 'https://license.test/check');
        $app['config']->set('installer.license.local_bypass', false);
        $app['config']->set('installer.updates.url', 'https://updates.test/version.json');
        $app['config']->set('installer.updates.current_version', '1.0.0');
        $app['config']->set('database.default', 'testing');
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    }
}
