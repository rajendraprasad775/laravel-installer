<?php

namespace RkLabs\Installer\Console;

use Illuminate\Console\Command;
use RkLabs\Installer\License\LicenseManager;

/**
 * Re-check the saved purchase code. Schedule it, e.g. weekly:
 *   Schedule::command('installer:license-recheck')->weekly();
 */
class LicenseRecheckCommand extends Command
{
    protected $signature = 'installer:license-recheck';

    protected $description = 'Check the saved purchase code with the licence server again';

    public function handle(LicenseManager $license): int
    {
        $result = $license->recheck();

        $result['revoked'] ? $this->error($result['message']) : $this->info($result['message']);

        return $result['revoked'] ? self::FAILURE : self::SUCCESS;
    }
}
