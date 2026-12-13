<?php

namespace RkLabs\Installer\Updates;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * "Is there a newer version?" — reads a small JSON file you host (see
 * server/version.json.example) and compares it with config('installer.updates.current_version').
 *
 * Read-only: nothing is downloaded or installed. Results are cached so admin pages
 * stay fast and your server is asked a few times a day at most.
 */
class UpdateChecker
{
    public function isEnabled(): bool
    {
        return (bool) config('installer.updates.enabled', true) && trim((string) config('installer.updates.url')) !== '';
    }

    public function currentVersion(): string
    {
        return (string) config('installer.updates.current_version', '1.0.0');
    }

    /**
     * @return array{version: string, released_at: ?string, changelog: ?string, download_url: ?string}|null
     */
    public function latest(bool $fresh = false): ?array
    {
        if (! $this->isEnabled()) {
            return null;
        }

        $key = 'rklabs-installer:latest:'.md5((string) config('installer.updates.url'));

        if ($fresh) {
            Cache::forget($key);
        }

        try {
            return Cache::remember($key, now()->addMinutes((int) config('installer.updates.cache_minutes', 360)), function (): ?array {
                return $this->fetch();
            });
        } catch (\Throwable) {
            // No cache store yet (e.g. during install): ask directly.
            return $this->fetch();
        }
    }

    /**
     * @return array{version: string, released_at: ?string, changelog: ?string, download_url: ?string}|null
     */
    public function available(bool $fresh = false): ?array
    {
        $latest = $this->latest($fresh);

        if ($latest === null || version_compare($latest['version'], $this->currentVersion(), '<=')) {
            return null;
        }

        return $latest;
    }

    /**
     * @return array{version: string, released_at: ?string, changelog: ?string, download_url: ?string}|null
     */
    protected function fetch(): ?array
    {
        try {
            $response = Http::acceptJson()->timeout(8)->get((string) config('installer.updates.url'));
        } catch (\Throwable) {
            return null;
        }

        $data = $response->successful() ? $response->json() : null;

        if (! is_array($data) || ! isset($data['version']) || ! preg_match('/^\d+(\.\d+){0,3}([-.+][0-9A-Za-z.-]+)?$/', (string) $data['version'])) {
            return null;
        }

        $download = isset($data['download_url']) && str_starts_with((string) $data['download_url'], 'https://')
            ? (string) $data['download_url']
            : null;

        return [
            'version' => (string) $data['version'],
            'released_at' => isset($data['released_at']) ? (string) $data['released_at'] : null,
            'changelog' => isset($data['changelog']) ? (string) $data['changelog'] : null,
            'download_url' => $download,
        ];
    }
}
