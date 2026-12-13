<?php

namespace RkLabs\Installer\Console;

use Illuminate\Console\Command;
use RkLabs\Installer\Updates\UpdateChecker;

class CheckUpdateCommand extends Command
{
    protected $signature = 'installer:check-update';

    protected $description = 'Check whether a newer version has been released';

    public function handle(UpdateChecker $updates): int
    {
        if (! $updates->isEnabled()) {
            $this->warn('Update checks are off: set installer.updates.url.');

            return self::SUCCESS;
        }

        $latest = $updates->available(fresh: true);

        if ($latest === null) {
            $this->info('You are on the latest version ('.$updates->currentVersion().').');

            return self::SUCCESS;
        }

        $this->info("Version {$latest['version']} is available (you have {$updates->currentVersion()}).");

        if ($latest['download_url']) {
            $this->line('Download: '.$latest['download_url']);
        }

        return self::SUCCESS;
    }
}
