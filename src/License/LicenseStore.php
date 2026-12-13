<?php

namespace RkLabs\Installer\License;

/**
 * The saved licence: a JSON file in storage/app (not web-accessible).
 *
 * The purchase code is kept so the licence can be re-checked later; it belongs
 * to the buyer and lives on the buyer's own server.
 */
class LicenseStore
{
    /**
     * @return array{verified: bool, purchase_code: ?string, purchase_code_masked: ?string, buyer: ?string, license: ?string, item_id: ?string, item_name: ?string, supported_until: ?string, verified_at: ?string, revoked_reason: ?string, dev_mode: bool}
     */
    public function read(): array
    {
        $empty = [
            'verified' => false, 'purchase_code' => null, 'purchase_code_masked' => null, 'buyer' => null,
            'license' => null, 'item_id' => null, 'item_name' => null, 'supported_until' => null,
            'verified_at' => null, 'revoked_reason' => null, 'dev_mode' => false,
        ];

        $path = $this->path();
        if (! is_file($path)) {
            return $empty;
        }

        $data = json_decode((string) file_get_contents($path), true);

        return is_array($data) ? array_merge($empty, array_intersect_key($data, $empty)) : $empty;
    }

    public function isVerified(): bool
    {
        return $this->read()['verified'] === true;
    }

    /**
     * @param  array<string, mixed>  $sale
     */
    public function saveVerified(string $code, array $sale, bool $devMode): void
    {
        $this->write([
            'verified' => true,
            'purchase_code' => strtolower(trim($code)),
            'purchase_code_masked' => LicenseManager::mask($code),
            'buyer' => data_get($sale, 'buyer'),
            'license' => data_get($sale, 'license'),
            'item_id' => ($id = data_get($sale, 'item.id')) !== null ? (string) $id : null,
            'item_name' => data_get($sale, 'item.name'),
            'supported_until' => data_get($sale, 'supported_until'),
            'verified_at' => now()->toIso8601String(),
            'revoked_reason' => null,
            'dev_mode' => $devMode,
        ]);
    }

    public function revoke(string $reason): void
    {
        $this->write(array_merge($this->read(), ['verified' => false, 'revoked_reason' => $reason]));
    }

    public function clear(): void
    {
        @unlink($this->path());
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function write(array $data): void
    {
        $path = $this->path();

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES).PHP_EOL, LOCK_EX);
    }

    protected function path(): string
    {
        return (string) config('installer.license.storage', storage_path('app/installer-license.json'));
    }
}
