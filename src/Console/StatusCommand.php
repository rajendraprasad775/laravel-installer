<?php

namespace RkLabs\Installer\Console;

use Illuminate\Console\Command;
use RkLabs\Installer\License\LicenseManager;
use RkLabs\Installer\Support\InstallState;

class StatusCommand extends Command
{
    protected $signature = 'installer:status';

    protected $description = 'Show which installer steps are done and the licence state';

    public function handle(InstallState $state, LicenseManager $license): int
    {
        $rows = array_map(fn (string $step): array => [$step, $state->isDone($step) ? 'done' : '—'], $state->steps());
        $this->table(['Step', 'State'], $rows);

        $saved = $license->store()->read();
        $this->line('Installed: '.($state->isInstalled() ? 'yes' : 'no'));
        $this->line('Licence: '.($license->isEnabled() ? ($saved['verified'] ? 'verified ('.$saved['purchase_code_masked'].')' : 'not verified') : 'check disabled'));

        if ($saved['revoked_reason']) {
            $this->warn('Revoked: '.$saved['revoked_reason']);
        }

        return self::SUCCESS;
    }
}
