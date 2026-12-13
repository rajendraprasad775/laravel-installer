<?php

namespace RkLabs\Installer\Tests\Unit;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Http;
use RkLabs\Installer\Tests\TestCase;
use RkLabs\Installer\Updates\UpdateChecker;

class UpdateCheckerTest extends TestCase
{
    public function test_newer_version_is_reported_and_shown(): void
    {
        Http::fake(['updates.test/*' => Http::response(['version' => '1.2.0', 'changelog' => 'Faster reports', 'download_url' => 'https://codecanyon.net/downloads'])]);

        $latest = app(UpdateChecker::class)->available();

        $this->assertSame('1.2.0', $latest['version']);
        $html = Blade::render('<x-installer::update-notice />');
        $this->assertStringContainsString('Version 1.2.0 is available', $html);
        $this->assertStringContainsString('https://codecanyon.net/downloads', $html);
    }

    public function test_same_or_older_version_shows_nothing(): void
    {
        Http::fake(['updates.test/*' => Http::response(['version' => '1.0.0'])]);

        $this->assertNull(app(UpdateChecker::class)->available());
        $this->assertSame('', trim(Blade::render('<x-installer::update-notice />')));
    }

    public function test_bad_answers_and_non_https_links_are_ignored(): void
    {
        Http::fakeSequence('updates.test/*')
            ->push(['version' => '<script>'])
            ->push(['version' => '2.0.0', 'download_url' => 'javascript:alert(1)']);

        $checker = app(UpdateChecker::class);
        $this->assertNull($checker->available(fresh: true));
        $this->assertNull($checker->available(fresh: true)['download_url']);
    }

    public function test_results_are_cached(): void
    {
        Http::fake(['updates.test/*' => Http::response(['version' => '1.2.0'])]);

        app(UpdateChecker::class)->latest();
        app(UpdateChecker::class)->latest();

        Http::assertSentCount(1);
    }
}
