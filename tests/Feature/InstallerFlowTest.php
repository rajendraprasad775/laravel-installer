<?php

namespace RkLabs\Installer\Tests\Feature;

use Illuminate\Support\Facades\Http;
use RkLabs\Installer\Http\Middleware\InstallerOpen;
use RkLabs\Installer\Tests\TestCase;

class InstallerFlowTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);
        $app['config']->set('installer.except', ['up']);
        $app['router']->get('/dashboard', fn () => 'dashboard')->middleware('web');
    }

    public function test_pages_redirect_to_the_installer_until_installed(): void
    {
        $this->get('/dashboard')->assertRedirect('/install');

        touch(config('installer.lock_file'));

        $this->get('/dashboard')->assertOk()->assertSee('dashboard');
    }

    public function test_welcome_then_requirements(): void
    {
        $this->get('/install')->assertOk()->assertSee('Welcome');
        $this->get('/install/requirements')->assertOk()->assertSee('Server requirements');
    }

    public function test_later_steps_cannot_be_opened_before_the_licence(): void
    {
        $this->get('/install/admin')->assertRedirect(route('installer.license'));
        $this->get('/install/environment')->assertRedirect(route('installer.license'));
        $this->post('/install/admin', ['name' => 'x'])->assertRedirect(route('installer.license'));
    }

    public function test_rejected_code_stays_on_the_licence_step(): void
    {
        Http::fake(['license.test/*' => Http::response(['error' => 'Not found'], 404)]);

        $this->from('/install/license')
            ->post('/install/license', ['purchase_code' => 'a1b2c3d4-e5f6-7890-abcd-ef1234567890'])
            ->assertRedirect('/install/license')
            ->assertSessionHas('installer_error');
    }

    public function test_accepted_code_opens_the_next_step(): void
    {
        Http::fake(['license.test/*' => Http::response(['item' => ['id' => 1]])]);

        $this->post('/install/license', ['purchase_code' => 'a1b2c3d4-e5f6-7890-abcd-ef1234567890'])
            ->assertRedirect(route('installer.environment'))
            ->assertSessionHas('installer_success');
    }

    public function test_installer_closes_after_install_but_shows_finish_once(): void
    {
        touch(config('installer.lock_file'));

        $this->get('/install')->assertRedirect('/login');
        $this->post('/install/admin', [])->assertRedirect('/login');

        $this->withSession([InstallerOpen::JUST_FINISHED => true])
            ->get('/install/finish')
            ->assertOk()
            ->assertSee('all set');
    }

    public function test_licence_middleware_sends_admins_to_activation_when_revoked(): void
    {
        touch(config('installer.lock_file'));
        $this->app['router']->get('/admin-area', fn () => 'admin')->middleware(['web', 'installer.licensed']);

        $this->get('/admin-area')->assertRedirect(route('installer.activate'));
        $this->get('/install/activate')->assertOk()->assertSee('License activation');
    }

    public function test_revoked_redirect_config_overrides_the_activation_page(): void
    {
        touch(config('installer.lock_file'));
        config(['installer.license.revoked_redirect' => '/admin/activate']);
        $this->app['router']->get('/admin-area', fn () => 'admin')->middleware(['web', 'installer.licensed']);

        $this->get('/admin-area')->assertRedirect('/admin/activate');
    }
}
