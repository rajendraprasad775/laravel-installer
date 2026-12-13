<?php

use Illuminate\Support\Facades\Route;
use RkLabs\Installer\Http\Controllers\InstallerController;
use RkLabs\Installer\Http\Middleware\InstallerOpen;
use RkLabs\Installer\Http\Middleware\ThrottleInstaller;

$prefix = trim((string) config('installer.route_prefix', 'install'), '/');
$name = (string) config('installer.route_name', 'installer.');

Route::middleware(['web', InstallerOpen::class])->prefix($prefix)->name($name)->group(function () {
    Route::get('/', [InstallerController::class, 'index'])->name('welcome');
    Route::get('requirements', [InstallerController::class, 'requirements'])->name('requirements');
    Route::get('permissions', [InstallerController::class, 'permissions'])->name('permissions');
    Route::get('license', [InstallerController::class, 'license'])->name('license');
    Route::post('license', [InstallerController::class, 'verifyLicense'])->middleware(ThrottleInstaller::class.':10,license')->name('license.verify');
    Route::get('environment', [InstallerController::class, 'environment'])->name('environment');
    Route::post('environment', [InstallerController::class, 'saveEnvironment'])->middleware(ThrottleInstaller::class.':30,step')->name('environment.save');
    Route::get('database', [InstallerController::class, 'database'])->name('database');
    Route::post('database', [InstallerController::class, 'runDatabase'])->middleware(ThrottleInstaller::class.':30,step')->name('database.run');
    Route::get('admin', [InstallerController::class, 'admin'])->name('admin');
    Route::post('admin', [InstallerController::class, 'createAdmin'])->middleware(ThrottleInstaller::class.':30,step')->name('admin.create');
    Route::get('finish', [InstallerController::class, 'finish'])->name('finish');
});

// Re-activate a licence after install (used by the "installer.licensed" middleware).
Route::middleware('web')->prefix($prefix)->name($name)->group(function () {
    Route::get('activate', [InstallerController::class, 'activate'])->name('activate');
    Route::post('activate', [InstallerController::class, 'saveActivation'])->middleware(ThrottleInstaller::class.':10,license')->name('activate.save');
});
