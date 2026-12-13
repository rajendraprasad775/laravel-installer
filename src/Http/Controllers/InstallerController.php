<?php

namespace RkLabs\Installer\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\ResponseFactory;
use RkLabs\Installer\Contracts\CreatesAdmin;
use RkLabs\Installer\Http\Middleware\InstallerOpen;
use RkLabs\Installer\License\LicenseManager;
use RkLabs\Installer\Support\EnvWriter;
use RkLabs\Installer\Support\InstallState;
use RkLabs\Installer\Support\Requirements;

/**
 * The installer wizard: welcome → requirements → permissions → licence → environment
 * → database → admin → finish. Steps that are turned off in config are skipped.
 *
 * Every page checks InstallState::canOpen(), so a step only opens once the ones before
 * it are done. Actions redirect back with a flash message; on failure the buyer stays
 * on the same step.
 */
class InstallerController extends Controller
{
    public function __construct(
        protected InstallState $state,
        protected Requirements $requirements,
        protected LicenseManager $license,
    ) {}

    public function index()
    {
        // Welcome until the buyer has entered something (licence, or .env when there is no licence step).
        $firstInput = in_array('license', $this->state->steps(), true) ? 'license' : 'environment';

        if (! $this->state->isDone($firstInput)) {
            return $this->page('welcome');
        }

        return $this->toStep($this->state->furthestAllowed());
    }

    public function requirements()
    {
        return $this->guard('requirements') ?? $this->page('requirements', [
            'phpVersion' => PHP_VERSION,
            'phpRequired' => $this->requirements->phpRequired(),
            'phpOk' => $this->requirements->phpOk(),
            'extensions' => $this->requirements->extensions(),
        ]);
    }

    public function permissions()
    {
        return $this->guard('permissions') ?? $this->page('permissions', [
            'folders' => $this->requirements->permissions(),
        ]);
    }

    public function license()
    {
        return $this->guard('license') ?? $this->page('license', [
            'saved' => $this->license->store()->read(),
            'devMode' => $this->license->isDevMode(),
        ]);
    }

    public function verifyLicense(Request $request): RedirectResponse
    {
        if ($redirect = $this->guard('license')) {
            return $redirect;
        }

        $request->validate(['purchase_code' => ['required', 'string', 'max:64']]);

        $result = $this->license->verify((string) $request->input('purchase_code'));

        if (! $result['ok']) {
            return back()->withInput()->with('installer_error', $result['message']);
        }

        return $this->toStep($this->state->furthestAllowed())->with('installer_success', $result['message']);
    }

    public function environment(Request $request)
    {
        return $this->guard('environment') ?? $this->page('environment', [
            'drivers' => $this->drivers(),
            'defaultUrl' => $request->getSchemeAndHttpHost().rtrim($request->getBaseUrl(), '/'),
        ]);
    }

    public function saveEnvironment(Request $request): RedirectResponse
    {
        if ($redirect = $this->guard('environment')) {
            return $redirect;
        }

        $data = $request->validate([
            'app_url' => ['required', 'url', 'max:255'],
            'db_connection' => ['required', Rule::in($this->drivers())],
            'db_host' => ['exclude_if:db_connection,sqlite', 'required', 'string', 'max:255'],
            'db_port' => ['exclude_if:db_connection,sqlite', 'required', 'integer', 'between:1,65535'],
            'db_database' => ['exclude_if:db_connection,sqlite', 'required', 'string', 'max:255'],
            'db_username' => ['exclude_if:db_connection,sqlite', 'required', 'string', 'max:255'],
            'db_password' => ['exclude_if:db_connection,sqlite', 'nullable', 'string', 'max:255'],
        ]);

        if ($data['db_connection'] !== 'sqlite' && ($error = $this->testConnection($data)) !== null) {
            return back()->withInput($request->except('db_password'))
                ->with('installer_error', __('installer::installer.environment.connection_failed', ['message' => $error]));
        }

        $envPath = base_path('.env');

        if (is_file($envPath) ? ! is_writable($envPath) : ! is_writable(base_path())) {
            return back()->withInput($request->except('db_password'))->with('installer_error', __('installer::installer.environment.not_writable'));
        }

        try {
            $content = EnvWriter::build($data);
        } catch (\Throwable $e) {
            return back()->withInput($request->except('db_password'))->with('installer_error', $e->getMessage());
        }

        if (file_put_contents($envPath, $content) === false) {
            return back()->with('installer_error', __('installer::installer.environment.not_writable'));
        }

        $this->state->refreshConfiguration();

        if (! $this->state->databaseConnected()) {
            return back()->withInput($request->except('db_password'))
                ->with('installer_error', __('installer::installer.environment.connection_failed', ['message' => '']));
        }

        return $this->toStep($this->state->furthestAllowed())->with('installer_success', __('installer::installer.environment.saved'));
    }

    public function database()
    {
        return $this->guard('database') ?? $this->page('database', [
            'seeders' => (array) config('installer.seeders', []),
        ]);
    }

    public function runDatabase(): RedirectResponse
    {
        if ($redirect = $this->guard('database')) {
            return $redirect;
        }

        @set_time_limit(300);

        try {
            $this->state->refreshConfiguration();
            Artisan::call('migrate', ['--force' => true]);

            foreach ((array) config('installer.seeders', []) as $seeder) {
                Artisan::call('db:seed', ['--class' => $seeder, '--force' => true]);
            }
        } catch (\Throwable $e) {
            report($e);

            return back()->with('installer_error', __('installer::installer.database.failed', ['message' => $e->getMessage()]));
        }

        if (config('installer.storage_link', true) && ! file_exists(public_path('storage'))) {
            try {
                Artisan::call('storage:link');
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $this->completeIfReady(__('installer::installer.database.done'));
    }

    public function admin()
    {
        return $this->guard('admin') ?? $this->page('admin', [
            'minLength' => (int) config('installer.admin.min_password_length', 8),
        ]);
    }

    public function createAdmin(Request $request): RedirectResponse
    {
        if ($redirect = $this->guard('admin')) {
            return $redirect;
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:'.(int) config('installer.admin.min_password_length', 8), 'confirmed'],
        ]);

        $creator = app(CreatesAdmin::class);

        // Never a second admin through the public installer.
        if ($creator->exists()) {
            return $this->completeIfReady(null);
        }

        try {
            $creator->create($data);
        } catch (\Throwable $e) {
            report($e);

            return back()->withInput($request->except('password', 'password_confirmation'))
                ->with('installer_error', __('installer::installer.admin.failed', ['message' => $e->getMessage()]));
        }

        return $this->completeIfReady(__('installer::installer.admin.created'));
    }

    public function finish(Request $request)
    {
        if (! $this->state->isInstalled()) {
            if ($redirect = $this->guard('finish')) {
                return $redirect;
            }

            $this->state->markInstalled();
        }

        return $this->page('finish', [
            'loginUrl' => url((string) config('installer.redirect_after_install', '/login')),
        ]);
    }

    /**
     * Re-activation page, open after install (e.g. when a re-check revoked the licence).
     */
    public function activate()
    {
        return $this->render('activate', 'activate', [
            'appName' => (string) config('installer.app_name'),
            'accentColor' => (string) config('installer.accent_color'),
            'saved' => $this->license->store()->read(),
            'verified' => $this->license->isVerified(),
        ]);
    }

    public function saveActivation(Request $request): RedirectResponse
    {
        $request->validate(['purchase_code' => ['required', 'string', 'max:64']]);
        $result = $this->license->verify((string) $request->input('purchase_code'));

        return back()->withInput()->with($result['ok'] ? 'installer_success' : 'installer_error', $result['message']);
    }

    protected function completeIfReady(?string $message): RedirectResponse
    {
        $next = $this->state->furthestAllowed();

        if ($next === 'finish') {
            if (! $this->state->markInstalled()) {
                session()->flash('installer_warning', __('installer::installer.finish.lock_failed'));
            }
            session()->flash(InstallerOpen::JUST_FINISHED, true);
        }

        $redirect = $this->toStep($next);

        return $message ? $redirect->with('installer_success', $message) : $redirect;
    }

    /**
     * Redirect to the furthest step when this one is not open yet.
     */
    protected function guard(string $step): ?RedirectResponse
    {
        return $this->state->canOpen($step) ? null : $this->toStep($this->state->furthestAllowed());
    }

    protected function toStep(string $step): RedirectResponse
    {
        return redirect()->route(config('installer.route_name', 'installer.').$step);
    }

    /**
     * Render one installer step. In "blade" mode (the default) it returns the
     * package's own view; in "inertia" mode it returns an Inertia response to
     * the app's own page component, with the same data. ("none" mode registers
     * no routes, so this is never reached.)
     *
     * @param  array<string, mixed>  $data
     */
    protected function page(string $step, array $data = [])
    {
        return $this->render('steps.'.$step, $step, array_merge($this->stepData($step), $data));
    }

    /**
     * The step-data contract: everything a front end (Blade or React) needs to
     * draw the wizard chrome for a given step. Apps in "inertia" mode receive
     * this (plus the step's own data) as Inertia props.
     *
     * @return array<string, mixed>
     */
    public function stepData(string $step): array
    {
        $steps = $this->state->steps();

        return [
            'appName' => (string) config('installer.app_name'),
            'accentColor' => (string) config('installer.accent_color'),
            'steps' => $steps,
            'current' => $step,
            'currentIndex' => (int) array_search($step, $steps, true),
            'done' => array_combine($steps, array_map(
                fn (string $s): bool => $s !== $step && ($s === 'welcome' ? $step !== 'welcome' : $this->state->isDone($s)),
                $steps,
            )),
            'next' => $steps[array_search($step, $steps, true) + 1] ?? null,
            'canContinue' => $this->state->isDone($step),
            'routeName' => (string) config('installer.route_name', 'installer.'),
        ];
    }

    /**
     * Render a view in the configured UI mode.
     *
     * @param  array<string, mixed>  $data
     */
    protected function render(string $bladeView, string $step, array $data)
    {
        if (config('installer.ui', 'blade') === 'inertia') {
            $component = $this->inertiaComponent($step);

            return app(ResponseFactory::class)->render($component, $data);
        }

        return view('installer::'.$bladeView, $data);
    }

    /**
     * Resolve the Inertia page component for a step. Set installer.inertia.component
     * to one page that switches on the "current" prop, or installer.inertia.components
     * to a per-step map.
     */
    protected function inertiaComponent(string $step): string
    {
        $map = (array) config('installer.inertia.components', []);

        return (string) ($map[$step] ?? config('installer.inertia.component', 'Installer/Index'));
    }

    /**
     * @return list<string>
     */
    protected function drivers(): array
    {
        return array_values(array_intersect((array) config('installer.database_drivers', ['mysql', 'sqlite']), ['mysql', 'mariadb', 'pgsql', 'sqlite']));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function testConnection(array $data): ?string
    {
        config(['database.connections.rklabs_installer_test' => [
            'driver' => $data['db_connection'],
            'host' => $data['db_host'],
            'port' => $data['db_port'],
            'database' => $data['db_database'],
            'username' => $data['db_username'],
            'password' => $data['db_password'] ?? '',
            'charset' => $data['db_connection'] === 'pgsql' ? 'utf8' : 'utf8mb4',
            'prefix' => '',
        ]]);

        try {
            DB::connection('rklabs_installer_test')->getPdo();

            return null;
        } catch (\Throwable $e) {
            return $e->getMessage();
        } finally {
            DB::purge('rklabs_installer_test');
        }
    }
}
