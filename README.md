# rklabs/laravel-installer

A web installer for Laravel apps sold on CodeCanyon. The buyer uploads the files, opens the site, and is guided through:

1. **Welcome**
2. **Requirements**: PHP version and extensions.
3. **Permissions**: folders that must be writable.
4. **License**: Envato purchase code, checked by your own license server.
5. **Environment**: site URL and database (MySQL, MariaDB, PostgreSQL or SQLite; MySQL and SQLite are on by default), written to `.env`.
6. **Database**: migrations, your seeders, `storage:link`.
7. **Admin**: first admin account.
8. **Finish**

It also includes a license re-check, an activation page for revoked licenses, and an "update available" notice.

It works on a fresh upload with no `.env`. Until install finishes, the package uses file sessions and cache, the sync queue and a temporary key, so the installer never needs database tables that don't exist yet.

Supports Laravel 11, 12 and 13 on PHP 8.2 or later. MIT licensed.

## Install

The package isn't on Packagist yet. Use a path or VCS repository:

```json
"repositories": [{ "type": "path", "url": "packages/laravel-installer" }],
"require": { "rklabs/laravel-installer": "*" }
```

```bash
composer update rklabs/laravel-installer
php artisan vendor:publish --tag=installer-config
```

The service provider is auto-discovered. Optional: `--tag=installer-views` and `--tag=installer-lang` to restyle or translate.

## Configure (`config/installer.php`)

| Key | What it does |
|---|---|
| `app_name`, `logo`, `accent_color` | Branding in the installer |
| `ui` | `blade` (default), `inertia`, or `none` — see [UI modes](#ui-modes) |
| `route_prefix` | Installer URL, default `/install` |
| `redirect_after_install` | Where the Finish button goes, default `/login` |
| `except` | Paths that still work before install, e.g. `up`, `build/*` |
| `lock_file` | File that marks the app installed (`storage/app/installed`) |
| `requirements`, `permissions` | What the check steps look at |
| `database_drivers`, `env_defaults` | Drivers the buyer can pick, values forced into `.env` |
| `seeders` | Seeder classes to run after migrating |
| `admin.*` | Model, extra attributes (e.g. `['role' => 'admin']`) and minimum password length |
| `license.*` | License server URL, optional item ID, storage, timeout |
| `updates.*` | Update JSON URL, current version, cache time |

Set `license.enabled` to `false` for a free product, or `admin.enabled` to `false` if your seeders create the admin.

## UI modes

The engine (requirements, licence, `.env` writer, install state, update checker) is separate from how the pages look. Pick a front end with `installer.ui`:

### `blade` (default)

The package's own Blade views. Nothing to build — good for a plain Laravel app or a quick start.

### `inertia` — your own React/Vue pages

For Inertia apps that want the installer to match the rest of the UI. The controller returns `Inertia::render()` with the same step data as props, to a component you choose:

```php
'ui' => 'inertia',
'inertia' => [
    'component' => 'Installer/Index',          // one page that switches on the `current` prop
    // 'components' => ['license' => 'Installer/License'],  // or a per-step map (overrides `component`)
],
```

Each page receives: `current`, `currentIndex`, `steps`, `done`, `next`, `canContinue`, `appName`, `accentColor`, plus that step's own data (e.g. `phpVersion`, `extensions`, `folders`, `saved` licence). Your pages post back to the same `installer.*` routes. Requires `inertiajs/inertia-laravel` (listed under `suggest`).

### `none` — engine only

The package registers **no routes and no views**. Your app owns the controller, routes and front end, and calls the services directly: `InstallState`, `Requirements`, `EnvWriter`, `LicenseManager`, `UpdateChecker`, and a `CreatesAdmin`. The licence middleware alias (`installer.licensed`) and the artisan commands are still registered. Use this when you already have an installer and only want the reusable engine (licence check, re-check, updates) behind it.

### Custom admin creation

If one model with attributes isn't enough (roles, teams, tenants), implement `RkLabs\Installer\Contracts\CreatesAdmin` and set `admin.creator` to your class:

```php
class CreateOwner implements CreatesAdmin
{
    public function exists(): bool { return User::role('owner')->exists(); }

    public function create(array $data): void
    {
        $user = User::create([...$data, 'password' => Hash::make($data['password'])]);
        $user->assignRole('owner');
    }
}
```

## License server

The Envato API token must never ship in your ZIP, so purchase codes are checked by a small script you host: [server/license-server.php](server/license-server.php). The package calls it with `GET ?code=…&domain=…&version=…`.

1. Upload `license-server.php` to your server, e.g. `https://license.example.com/verify.php`, over HTTPS.
2. Set these environment variables on that server:
   - `ENVATO_TOKEN`: a personal token from build.envato.com with "View your items' sales history".
   - `ENVATO_ITEM_ID`: your item ID. Envato assigns it when you upload the item. Until it is set, the script answers 503, so set it as soon as you have it.
   - `REVIEW_PURCHASE_CODE` (optional): a made-up code (run `uuidgen`) to give the Envato reviewer.
   - `ACTIVATION_LOG` (optional): a CSV path, which records time, masked code, domain and version.
3. Put the URL in `license.verify_url`.

Leave `license.item_id` empty: the server already checks the item. If you fill it in, the app also compares it with the server's answer.

On a live site the check never passes when the server can't be reached.

**Local development.** On a developer host — `localhost`, loopback IPs, and `*.test` / `*.local` — the check is skipped and the installer moves straight past the licence step. Public, buyable TLDs such as `.dev` and `.app` are **not** bypassed, so a paid live domain still has to activate. Set `license.local_bypass` to `false` to always check.

**Offline testing on another host.** Put a code in a file named `.installer-dev-code` in the app root. Only that code is accepted offline. Add the file to `.gitignore` and to your ZIP excludes, and **never ship it**.

### Re-checks and revoked licenses

`php artisan installer:license-recheck` asks the server again; schedule it weekly. The license is revoked only on a clear "no" (unknown code or wrong item). Timeouts and server errors keep it active.

To send admins to the activation page while the license is revoked or missing, add the `installer.licensed` middleware to your admin routes:

```php
Route::middleware(['auth', 'installer.licensed'])->group(...);
```

## Update notice

Host a JSON file (see [server/version.json.example](server/version.json.example)):

```json
{ "version": "1.1.0", "released_at": "2027-01-15", "changelog": "…", "download_url": "https://codecanyon.net/downloads" }
```

Set `updates.url` to it and `APP_VERSION` in each release. Then put the component where admins will see it:

```blade
<x-installer::update-notice />
```

It shows nothing when the app is up to date or the file can't be read. Results are cached (`updates.cache_minutes`), and only `https` download links are shown. One-click updating isn't included: buyers download the new version from CodeCanyon.

## Commands

| Command | Purpose |
|---|---|
| `installer:status` | Install and license state |
| `installer:license-recheck` | Ask the license server again |
| `installer:check-update` | Fetch the update JSON now |
| `installer:mark-installed` | Write the lock file for an install done by hand or on CI |

## Tests

```bash
composer install
vendor/bin/phpunit
```
