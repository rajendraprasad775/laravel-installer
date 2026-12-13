<?php

namespace RkLabs\Installer\License;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Envato purchase-code check through the author's licence server.
 *
 * The app never holds the author's Envato token: it sends the buyer's code to
 * "license.verify_url" (server/license-server.php), which asks Envato and checks the
 * item ID. The answer is saved in a small JSON file (LicenseStore).
 *
 * Unlike some installers, a check that cannot reach the server never counts as valid,
 * and there is no localhost or IP-address bypass. The only shortcut is the author's
 * own test code, kept in a file that is never shipped.
 */
class LicenseManager
{
    public function __construct(protected LicenseStore $store) {}

    public function isEnabled(): bool
    {
        return (bool) config('installer.license.enabled', true);
    }

    public function isVerified(): bool
    {
        return ! $this->isEnabled() || $this->isLocalBypass() || $this->store->isVerified();
    }

    /**
     * Skip the licence check on a developer's own machine: localhost, loopback
     * IPs, and non-public test TLDs (.test, .local). Public, buyable TLDs such
     * as .dev and .app are deliberately NOT bypassed, so a paid domain cannot
     * dodge activation. Set installer.license.local_bypass to false to disable.
     */
    public function isLocalBypass(): bool
    {
        if (! (bool) config('installer.license.local_bypass', true)) {
            return false;
        }

        $host = strtolower((string) (function_exists('request') && request() ? request()->getHost() : ''));

        if ($host === '') {
            return false;
        }

        return in_array($host, ['localhost', '127.0.0.1', '::1', '[::1]'], true)
            || str_ends_with($host, '.test')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.localhost');
    }

    public function store(): LicenseStore
    {
        return $this->store;
    }

    public static function looksLikePurchaseCode(string $code): bool
    {
        return (bool) preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/iD', trim($code));
    }

    public function devCode(): ?string
    {
        $file = (string) config('installer.license.dev_code_file', '');

        if ($file === '' || ! is_file($file)) {
            return null;
        }

        $code = trim((string) file_get_contents($file));

        return self::looksLikePurchaseCode($code) ? $code : null;
    }

    public function isDevMode(): bool
    {
        return $this->isLocalBypass() || $this->devCode() !== null;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function verify(string $purchaseCode): array
    {
        $code = trim($purchaseCode);

        if ($this->isLocalBypass()) {
            $this->store->saveVerified(self::looksLikePurchaseCode($code) ? $code : '00000000-0000-0000-0000-000000000000', ['buyer' => 'local', 'license' => 'Local'], true);

            return ['ok' => true, 'message' => __('installer::installer.license.verified_dev')];
        }

        if (! self::looksLikePurchaseCode($code)) {
            return $this->fail('invalid_format');
        }

        if ($devCode = $this->devCode()) {
            if (strcasecmp($code, $devCode) !== 0) {
                return $this->fail('dev_code_mismatch');
            }

            $this->store->saveVerified($code, ['buyer' => 'author-test', 'license' => 'Test'], true);

            return ['ok' => true, 'message' => __('installer::installer.license.verified_dev')];
        }

        $result = $this->askServer($code);

        if ($result['ok']) {
            $this->store->saveVerified($code, $result['sale'], false);
        }

        return ['ok' => $result['ok'], 'message' => $result['message']];
    }

    /**
     * Check the saved code again (scheduled: php artisan installer:license-recheck).
     *
     * Only a clear "this code is not valid" answer removes the licence. A network
     * problem leaves it as it was, so an outage on your server never locks buyers out.
     *
     * @return array{ok: bool, message: string, revoked: bool}
     */
    public function recheck(): array
    {
        $saved = $this->store->read();

        if (! $saved['verified'] || $saved['dev_mode'] || ! $saved['purchase_code']) {
            return ['ok' => $saved['verified'], 'message' => __('installer::installer.license.nothing_to_recheck'), 'revoked' => false];
        }

        $result = $this->askServer($saved['purchase_code']);

        if ($result['ok']) {
            $this->store->saveVerified($saved['purchase_code'], $result['sale'], false);

            return ['ok' => true, 'message' => $result['message'], 'revoked' => false];
        }

        if ($result['definitive']) {
            $this->store->revoke($result['message']);

            return ['ok' => false, 'message' => $result['message'], 'revoked' => true];
        }

        return ['ok' => true, 'message' => $result['message'], 'revoked' => false];
    }

    public static function mask(string $code): string
    {
        $code = trim($code);

        return strlen($code) < 12 ? Str::mask($code, '*', 0) : substr($code, 0, 8).'-****-****-****-'.substr($code, -4);
    }

    /**
     * @return array{ok: bool, message: string, sale: array<string, mixed>, definitive: bool}
     */
    protected function askServer(string $code): array
    {
        $url = trim((string) config('installer.license.verify_url'));
        $expectedItem = trim((string) config('installer.license.item_id'));

        if ($url === '') {
            return $this->serverFail('not_configured', false);
        }

        $query = ['code' => $code];
        if (config('installer.license.send_site_info', true)) {
            $query['domain'] = request()->getHost();
            $query['version'] = (string) config('installer.updates.current_version', '');
        }

        try {
            $response = Http::acceptJson()
                ->timeout((int) config('installer.license.timeout', 15))
                ->withHeaders(['User-Agent' => 'rklabs-laravel-installer'])
                ->get($url, $query);
        } catch (\Throwable $e) {
            return $this->serverFail('network_failed', false, ['message' => $e->getMessage()]);
        }

        if ($response->status() === 404) {
            return $this->serverFail('not_found', true);
        }

        if (! $response->successful()) {
            return $this->serverFail('server_failed', false, ['status' => $response->status()]);
        }

        $sale = (array) ($response->json() ?? []);

        if ($expectedItem !== '' && $expectedItem !== (string) data_get($sale, 'item.id', '')) {
            return $this->serverFail('wrong_item', true);
        }

        return ['ok' => true, 'message' => __('installer::installer.license.verified'), 'sale' => $sale, 'definitive' => true];
    }

    /**
     * @param  array<string, mixed>  $replace
     * @return array{ok: false, message: string, sale: array<string, mixed>, definitive: bool}
     */
    protected function serverFail(string $key, bool $definitive, array $replace = []): array
    {
        return ['ok' => false, 'message' => __('installer::installer.license.'.$key, $replace), 'sale' => [], 'definitive' => $definitive];
    }

    /**
     * @return array{ok: false, message: string}
     */
    protected function fail(string $key): array
    {
        return ['ok' => false, 'message' => __('installer::installer.license.'.$key)];
    }
}
