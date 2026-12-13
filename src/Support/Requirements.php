<?php

namespace RkLabs\Installer\Support;

/**
 * Server checks for the requirements and permissions steps.
 */
class Requirements
{
    public function phpRequired(): string
    {
        return (string) config('installer.requirements.php', '8.2.0');
    }

    public function phpOk(): bool
    {
        return version_compare(PHP_VERSION, $this->phpRequired(), '>=');
    }

    /**
     * @return list<array{name: string, ok: bool}>
     */
    public function extensions(): array
    {
        return array_map(
            static fn (string $ext): array => ['name' => $ext, 'ok' => extension_loaded($ext)],
            array_values((array) config('installer.requirements.extensions', [])),
        );
    }

    public function extensionsOk(): bool
    {
        foreach ($this->extensions() as $row) {
            if (! $row['ok']) {
                return false;
            }
        }

        return true;
    }

    /**
     * @return list<array{path: string, ok: bool}>
     */
    public function permissions(): array
    {
        return array_map(
            static fn (string $path): array => ['path' => $path, 'ok' => is_writable(base_path($path))],
            array_values((array) config('installer.permissions', [])),
        );
    }

    public function permissionsOk(): bool
    {
        foreach ($this->permissions() as $row) {
            if (! $row['ok']) {
                return false;
            }
        }

        return true;
    }
}
