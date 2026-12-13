<?php

namespace RkLabs\Installer\Console;

use Illuminate\Console\Command;
use RkLabs\Installer\Support\InstallState;

/**
 * For sites installed by hand (or before this package was added): closes the installer.
 */
class MarkInstalledCommand extends Command
{
    protected $signature = 'installer:mark-installed';

    protected $description = 'Close the web installer on a site that is already set up';

    public function handle(InstallState $state): int
    {
        if (! $state->markInstalled()) {
            $this->error('Could not write '.config('installer.lock_file').'. Check that storage/app is writable.');

            return self::FAILURE;
        }

        $this->info('Installer closed.');

        return self::SUCCESS;
    }
}
