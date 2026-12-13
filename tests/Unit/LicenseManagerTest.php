<?php

namespace RkLabs\Installer\Tests\Unit;

use Illuminate\Support\Facades\Http;
use RkLabs\Installer\License\LicenseManager;
use RkLabs\Installer\Tests\TestCase;

class LicenseManagerTest extends TestCase
{
    private const CODE = 'a1b2c3d4-e5f6-7890-abcd-ef1234567890';

    private function license(): LicenseManager
    {
        return app(LicenseManager::class);
    }

    public function test_wrong_format_never_reaches_the_server(): void
    {
        Http::fake();

        $this->assertFalse($this->license()->verify('12345')['ok']);
        Http::assertNothingSent();
    }

    public function test_server_answer_is_enough_without_an_item_id_in_the_app(): void
    {
        Http::fake(['license.test/*' => Http::response(['buyer' => 'b', 'item' => ['id' => null]])]);

        $this->assertTrue($this->license()->verify(self::CODE)['ok']);
        $this->assertTrue($this->license()->isVerified());
        $this->assertSame('a1b2c3d4-****-****-****-7890', $this->license()->store()->read()['purchase_code_masked']);
        Http::assertSent(fn ($r) => $r['code'] === self::CODE && $r['domain'] === 'localhost' && $r['version'] === '1.0.0');
    }

    public function test_item_id_in_the_app_is_compared_with_the_answer(): void
    {
        config(['installer.license.item_id' => '111']);
        Http::fake(['license.test/*' => Http::response(['item' => ['id' => 222]])]);

        $this->assertFalse($this->license()->verify(self::CODE)['ok']);
        $this->assertFalse($this->license()->isVerified());
    }

    public function test_unknown_code_and_server_errors_are_not_verified(): void
    {
        Http::fakeSequence('license.test/*')->push(['error' => 'Not found'], 404)->push('down', 503);

        $this->assertFalse($this->license()->verify(self::CODE)['ok']);
        $this->assertFalse($this->license()->verify(self::CODE)['ok']);
        $this->assertFalse($this->license()->isVerified());
    }

    public function test_missing_verify_url_fails_closed(): void
    {
        config(['installer.license.verify_url' => '']);
        Http::fake();

        $this->assertFalse($this->license()->verify(self::CODE)['ok']);
        Http::assertNothingSent();
    }

    public function test_author_test_code_file_works_offline_and_rejects_other_codes(): void
    {
        file_put_contents($this->tmp.'/dev-code', "00000000-0000-0000-0000-000000000000\n");
        Http::fake();

        $this->assertFalse($this->license()->verify(self::CODE)['ok']);
        $this->assertTrue($this->license()->verify('00000000-0000-0000-0000-000000000000')['ok']);
        $this->assertTrue($this->license()->store()->read()['dev_mode']);
        Http::assertNothingSent();
    }

    public function test_recheck_revokes_only_on_a_clear_no(): void
    {
        Http::fakeSequence('license.test/*')
            ->push(['item' => ['id' => 1]])
            ->push('down', 500)
            ->push(['error' => 'Not found'], 404);

        $this->license()->verify(self::CODE);

        $outage = $this->license()->recheck();
        $this->assertFalse($outage['revoked']);
        $this->assertTrue($this->license()->isVerified());

        $refunded = $this->license()->recheck();
        $this->assertTrue($refunded['revoked']);
        $this->assertFalse($this->license()->isVerified());
        $this->assertNotNull($this->license()->store()->read()['revoked_reason']);
    }

    public function test_disabled_check_counts_as_verified(): void
    {
        config(['installer.license.enabled' => false]);

        $this->assertTrue($this->license()->isVerified());
    }

    public function test_local_host_is_bypassed_but_public_tlds_are_not(): void
    {
        config(['installer.license.local_bypass' => true]);
        Http::fake();

        foreach (['localhost', 'shop.test', 'shop.local'] as $host) {
            $this->get('http://'.$host.'/');
            $this->assertTrue($this->license()->isLocalBypass(), $host.' should bypass');
            $this->assertTrue($this->license()->isVerified());
        }

        foreach (['shop.app', 'shop.dev', 'shop.com'] as $host) {
            $this->get('http://'.$host.'/');
            $this->assertFalse($this->license()->isLocalBypass(), $host.' must not bypass');
        }

        Http::assertNothingSent();
    }

    public function test_local_bypass_can_be_turned_off(): void
    {
        config(['installer.license.local_bypass' => false]);
        $this->get('http://localhost/');

        $this->assertFalse($this->license()->isLocalBypass());
        $this->assertFalse($this->license()->isVerified());
    }
}
