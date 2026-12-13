<?php

use RkLabs\Installer\Admin\ModelAdminCreator;

/*
|--------------------------------------------------------------------------
| rklabs/laravel-installer
|--------------------------------------------------------------------------
|
| Publish with: php artisan vendor:publish --tag=installer-config
| Every key below has a working default; change only what your app needs.
|
*/

return [

    // Shown in the installer header and page titles.
    'app_name' => env('APP_NAME', 'Laravel'),

    // Optional logo (URL or path under public/) and accent colour for the installer pages.
    'logo' => null,
    'accent_color' => '#7c3aed',

    /*
    | How the installer pages are rendered:
    |   'blade'   — the package's own Blade views (default; good for plain apps).
    |   'inertia' — return Inertia responses to YOUR React/Vue page component,
    |               so an Inertia app keeps its own look. See "inertia" below.
    |   'none'    — the package registers NO routes or views. Your app owns the
    |               controller, routes and front end, and calls the package
    |               services (InstallState, LicenseManager, EnvWriter, …) itself.
    */
    'ui' => 'blade',

    // Only used when ui => 'inertia'.
    'inertia' => [
        // One page component that switches on the "current" prop…
        'component' => 'Installer/Index',
        // …or a per-step map, e.g. ['license' => 'Installer/License']. Overrides "component".
        'components' => [],
    ],

    // The installer lives at /{route_prefix}. Route names start with "{route_name}".
    // Ignored when ui => 'none' (no routes are registered).
    'route_prefix' => 'install',
    'route_name' => 'installer.',

    // Where the "Go to login" button on the last step points.
    'redirect_after_install' => '/login',

    /*
    | Until the app is installed, send every web request to the installer.
    | Paths listed in "except" are left alone (health checks, assets…).
    */
    'redirect_if_not_installed' => true,
    'except' => ['up', 'build/*', 'storage/*', 'favicon.ico'],

    // Written when installation finishes. While it exists the installer stays closed.
    'lock_file' => storage_path('app/installed'),

    // Also set INSTALLED=true in .env when finishing (handy for config('app.installed') checks).
    'write_installed_env' => true,

    /*
    |--------------------------------------------------------------------------
    | Requirements step
    |--------------------------------------------------------------------------
    */
    'requirements' => [
        'php' => '8.2.0',
        'extensions' => [
            'pdo', 'mbstring', 'openssl', 'tokenizer', 'ctype', 'json', 'fileinfo', 'curl', 'xml',
        ],
    ],

    // Folders that must be writable, relative to the app root.
    'permissions' => [
        'storage/app',
        'storage/framework',
        'storage/logs',
        'bootstrap/cache',
    ],

    /*
    |--------------------------------------------------------------------------
    | Environment step
    |--------------------------------------------------------------------------
    | The new .env is built from this template. Values below are forced into it.
    */
    'env_template' => base_path('.env.example'),

    // Database types offered on the environment step: mysql, mariadb, pgsql, sqlite.
    'database_drivers' => ['mysql', 'sqlite'],

    // Where the SQLite file is created when the buyer picks SQLite.
    'sqlite_path' => database_path('database.sqlite'),

    'env_defaults' => [
        'APP_ENV' => 'production',
        'APP_DEBUG' => 'false',
    ],

    /*
    |--------------------------------------------------------------------------
    | Database step
    |--------------------------------------------------------------------------
    */
    // Seeder classes run after "php artisan migrate", in order.
    'seeders' => [
        // Database\Seeders\DatabaseSeeder::class,
    ],

    // Run "php artisan storage:link" (skipped quietly when the host forbids symlinks).
    'storage_link' => true,

    /*
    |--------------------------------------------------------------------------
    | Admin account step
    |--------------------------------------------------------------------------
    | The default creator saves a row on "model" with name, email and a hashed
    | password, plus "attributes". For anything else, point "creator" at your own
    | class implementing RkLabs\Installer\Contracts\CreatesAdmin.
    */
    'admin' => [
        'enabled' => true,
        'model' => 'App\\Models\\User',
        'attributes' => [
            // 'is_super_admin' => true,
            // 'email_verified_at' => now(),
        ],
        'creator' => ModelAdminCreator::class,
        'min_password_length' => 8,
    ],

    /*
    |--------------------------------------------------------------------------
    | Envato purchase-code check
    |--------------------------------------------------------------------------
    | "verify_url" points at server/license-server.php hosted by you. The item ID
    | is checked there (ENVATO_ITEM_ID), so you can ship before Envato assigns one.
    */
    'license' => [
        'enabled' => true,

        'verify_url' => '',

        // Optional extra check here. Leave empty when the licence server checks the item.
        'item_id' => '',

        // Skip the check on a developer's own machine (localhost, loopback,
        // *.test, *.local). Public TLDs such as .dev and .app are NOT bypassed,
        // so a paid live domain still has to activate. Set false to always check.
        'local_bypass' => true,

        // Your own test code, in a file that you never ship. One UUID per file.
        'dev_code_file' => base_path('.installer-dev-code'),

        // Send the site's domain and app version with each check, so your server can log them.
        'send_site_info' => true,

        // Where the "installer.licensed" middleware sends admins when the licence
        // is revoked. Empty = the package's own activation page. In "none" mode
        // set a route name (e.g. 'installer.index') or a path your app owns.
        'revoked_redirect' => '',

        'storage' => storage_path('app/installer-license.json'),

        'timeout' => 15,
    ],

    /*
    |--------------------------------------------------------------------------
    | Update notices
    |--------------------------------------------------------------------------
    | "url" returns JSON like server/version.json.example. When it lists a newer
    | version than "current_version", <x-installer::update-notice /> shows a banner.
    */
    'updates' => [
        'enabled' => true,
        'url' => '',
        'current_version' => env('APP_VERSION', '1.0.0'),
        'cache_minutes' => 360,
    ],

];
