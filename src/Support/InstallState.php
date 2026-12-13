<?php

namespace RkLabs\Installer\Support;

use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RkLabs\Installer\Contracts\CreatesAdmin;
use RkLabs\Installer\License\LicenseManager;

/**
 * Answers "how far has this install got?" and works out which installer step to show.
 *
 * Steps run in a fixed order; a step only opens once every step before it is done,
 * so nobody can jump to "create admin" without a licence, .env and database.
 */
class InstallState
{
    public const STEPS = ['welcome', 'requirements', 'permissions', 'license', 'environment', 'database', 'admin', 'finish'];

    public function __construct(
        protected Requirements $requirements,
        protected LicenseManager $license,
    ) {}

    public function isInstalled(): bool
    {
        $lock = (string) config('installer.lock_file');

        return $lock !== '' && is_file($lock);
    }

    /**
     * Returns false when neither the lock file nor .env could be written.
     */
    public function markInstalled(): bool
    {
        $lock = (string) config('installer.lock_file');
        $locked = false;

        if ($lock !== '') {
            if (! is_dir(dirname($lock))) {
                @mkdir(dirname($lock), 0755, true);
            }
            $locked = @file_put_contents($lock, now()->toIso8601String().PHP_EOL) !== false;
        }

        if (config('installer.write_installed_env') && is_file(base_path('.env')) && is_writable(base_path('.env'))) {
            $content = (string) file_get_contents(base_path('.env'));
            file_put_contents(base_path('.env'), EnvWriter::setValue($content, 'INSTALLED', 'true'));
        }

        return $locked;
    }

    /**
     * @return list<string>
     */
    public function steps(): array
    {
        return array_values(array_filter(self::STEPS, function (string $step): bool {
            return match ($step) {
                'license' => $this->license->isEnabled(),
                'admin' => (bool) config('installer.admin.enabled', true),
                default => true,
            };
        }));
    }

    /**
     * Is this step finished? "welcome" counts as done once the buyer moves on.
     */
    public function isDone(string $step): bool
    {
        return match ($step) {
            'welcome' => true,
            'requirements' => $this->requirements->phpOk() && $this->requirements->extensionsOk(),
            'permissions' => $this->requirements->permissionsOk(),
            'license' => ! $this->license->isEnabled() || $this->license->isVerified(),
            'environment' => $this->environmentReady() && $this->databaseConnected(),
            'database' => $this->migrated(),
            'admin' => ! config('installer.admin.enabled', true) || $this->adminExists(),
            'finish' => $this->isInstalled(),
            default => false,
        };
    }

    /**
     * The furthest step the buyer may open right now.
     */
    public function furthestAllowed(): string
    {
        $steps = $this->steps();

        foreach ($steps as $step) {
            if ($step === 'finish' || ! $this->isDone($step)) {
                return $step;
            }
        }

        return 'finish';
    }

    public function canOpen(string $step): bool
    {
        $steps = $this->steps();
        $target = array_search($step, $steps, true);
        $furthest = array_search($this->furthestAllowed(), $steps, true);

        return $target !== false && $furthest !== false && $target <= $furthest;
    }

    public function environmentReady(): bool
    {
        if (! is_file(base_path('.env'))) {
            return false;
        }

        $content = (string) file_get_contents(base_path('.env'));

        return (bool) preg_match('/^\s*APP_KEY\s*=\s*\S+/m', $content);
    }

    public function databaseConnected(): bool
    {
        try {
            DB::connection()->getPdo();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function migrated(): bool
    {
        try {
            return Schema::hasTable(config('database.migrations.table', 'migrations'))
                && DB::table(config('database.migrations.table', 'migrations'))->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    public function adminExists(): bool
    {
        try {
            return app(CreatesAdmin::class)->exists();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Reload .env and drop cached config and DB connections after the installer writes .env,
     * so the next steps run against the new database instead of a stale one.
     */
    public function refreshConfiguration(): void
    {
        $cached = base_path('bootstrap/cache/config.php');

        if (is_file($cached)) {
            @unlink($cached);
        }

        (new LoadEnvironmentVariables)->bootstrap(app());

        $env = (string) @file_get_contents(base_path('.env'));
        foreach (['DB_CONNECTION', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD', 'APP_KEY', 'APP_URL'] as $key) {
            $value = EnvWriter::readValue($env, $key);
            if ($value !== null) {
                $_ENV[$key] = $_SERVER[$key] = $value;
            }
        }

        $connection = EnvWriter::readValue($env, 'DB_CONNECTION');
        if ($connection) {
            config(['database.default' => $connection]);
            $base = "database.connections.{$connection}";
            foreach (['host' => 'DB_HOST', 'port' => 'DB_PORT', 'database' => 'DB_DATABASE', 'username' => 'DB_USERNAME', 'password' => 'DB_PASSWORD'] as $field => $key) {
                $value = EnvWriter::readValue($env, $key);
                if ($value !== null) {
                    config(["{$base}.{$field}" => $value]);
                }
            }
        }

        if ($key = EnvWriter::readValue($env, 'APP_KEY')) {
            config(['app.key' => $key]);
        }

        DB::purge();

        try {
            Artisan::call('config:clear');
        } catch (\Throwable) {
            // Not fatal: there may be no cached config to clear.
        }
    }
}
