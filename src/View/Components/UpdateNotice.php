<?php

namespace RkLabs\Installer\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;
use RkLabs\Installer\Updates\UpdateChecker;

/**
 * <x-installer::update-notice /> — a small banner when a newer version is out.
 * Renders nothing when you are up to date or update checks are off.
 */
class UpdateNotice extends Component
{
    /** @var array{version: string, released_at: ?string, changelog: ?string, download_url: ?string}|null */
    public ?array $latest;

    public string $current;

    public function __construct(UpdateChecker $updates)
    {
        $this->latest = $updates->available();
        $this->current = $updates->currentVersion();
    }

    public function shouldRender(): bool
    {
        return $this->latest !== null;
    }

    public function render(): View
    {
        return view('installer::components.update-notice');
    }
}
