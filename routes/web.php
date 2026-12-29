<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\GateController;
use App\Http\Controllers\LogController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SetupController;
use Illuminate\Support\Facades\Route;

Route::get('/brand/logo', [BrandController::class, 'logo'])->name('brand.logo');
Route::get('/brand/favicon', [BrandController::class, 'favicon'])->name('brand.favicon');
Route::post('/locale', [AuthController::class, 'locale'])->name('locale');
Route::post('/theme', [AuthController::class, 'theme'])->name('theme');
Route::get('/privacy', [ProfileController::class, 'privacy'])->name('privacy');

// First run: no company pack installed yet.
Route::get('/setup', [SetupController::class, 'show'])->name('setup');
Route::post('/setup', [SetupController::class, 'install'])->name('setup.install');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/auth/microsoft', [AuthController::class, 'redirectToMicrosoft'])->name('auth.microsoft');
    Route::get('/auth/microsoft/callback', [AuthController::class, 'microsoftCallback']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', [GateController::class, 'home'])->name('home');
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile');
    Route::get('/me/data', [ProfileController::class, 'data'])->name('me.data');

    Route::get('/gate', [GateController::class, 'show'])->name('gate');
    Route::post('/gate/refresh', [GateController::class, 'refresh'])->middleware('throttle:60,1')->name('gate.refresh');

    Route::middleware('role:guard,office,admin')->group(function () {
        Route::post('/gate/orders/{order}', [GateController::class, 'edit'])->name('gate.edit');
        Route::post('/gate/production', [GateController::class, 'production'])->name('gate.production');
        Route::post('/gate/production/{productionOrder}/done', [GateController::class, 'productionDone'])->name('gate.production.done');
    });

    Route::middleware('role:guard,admin')->group(function () {
        Route::post('/gate', [GateController::class, 'record'])->name('gate.record');
        Route::post('/gate/{visit}/close', [GateController::class, 'close'])->name('gate.close');
        Route::post('/gate/{visit}/cancel', [GateController::class, 'cancel'])->name('gate.cancel');
    });

    // What each role sees is narrowed in the controller.
    Route::get('/on-site', [LogController::class, 'onSite'])->name('onsite');
    Route::get('/log', [LogController::class, 'index'])->name('log');
    Route::get('/log/export.{format}', [LogController::class, 'export'])->whereIn('format', ['xlsx', 'pdf'])
        ->middleware(['role:office,viewer,auditor,admin', 'throttle:20,1'])->name('log.export');

    // Admins and auditors read; only admins change.
    Route::prefix('admin')->name('admin.')->middleware('role:admin,auditor')->group(function () {
        Route::get('/', fn () => redirect()->route(auth()->user()->isAdmin() ? 'admin.users.index' : 'admin.audit'))->name('index');
        Route::get('/audit', [Admin\AuditController::class, 'index'])->name('audit');

        Route::middleware('role:admin')->group(function () {
            Route::get('/users', [Admin\UserController::class, 'index'])->name('users.index');
            Route::get('/users/create', [Admin\UserController::class, 'create'])->name('users.create');
            Route::post('/users', [Admin\UserController::class, 'store'])->name('users.store');
            Route::get('/users/{user}/edit', [Admin\UserController::class, 'edit'])->name('users.edit');
            Route::put('/users/{user}', [Admin\UserController::class, 'update'])->name('users.update');

            Route::get('/departments', [Admin\DepartmentController::class, 'index'])->name('departments.index');
            Route::post('/departments', [Admin\DepartmentController::class, 'store'])->name('departments.store');
            Route::put('/departments/{department}', [Admin\DepartmentController::class, 'update'])->name('departments.update');
            Route::delete('/departments/{department}', [Admin\DepartmentController::class, 'destroy'])->name('departments.destroy');

            Route::get('/sites', [Admin\SiteController::class, 'index'])->name('sites.index');
            Route::post('/sites', [Admin\SiteController::class, 'store'])->name('sites.store');
            Route::put('/sites/{site}', [Admin\SiteController::class, 'update'])->name('sites.update');

            Route::get('/settings', [Admin\SettingsController::class, 'index'])->name('settings');
            Route::post('/settings/logo', [Admin\SettingsController::class, 'logo'])->name('settings.logo');
            Route::delete('/settings/logo', [Admin\SettingsController::class, 'logoRemove'])->name('settings.logo.remove');
            Route::post('/settings/favicon', [Admin\SettingsController::class, 'favicon'])->name('settings.favicon');
            Route::delete('/settings/favicon', [Admin\SettingsController::class, 'faviconRemove'])->name('settings.favicon.remove');
            Route::post('/settings/mail', [Admin\SettingsController::class, 'mailToggle'])->name('settings.mail');
            Route::post('/settings/mail/test', [Admin\SettingsController::class, 'mailTest'])->name('settings.mail.test');
            Route::post('/settings/pack', [Admin\SettingsController::class, 'packUpload'])->name('settings.pack');

            Route::get('/entra', [Admin\EntraController::class, 'pending'])->name('entra.pending');
            Route::post('/entra/approve', [Admin\EntraController::class, 'approve'])->name('entra.approve');
            Route::post('/entra/ignore', [Admin\EntraController::class, 'ignore'])->name('entra.ignore');
            Route::post('/entra/{candidate}/restore', [Admin\EntraController::class, 'restore'])->name('entra.restore');
            Route::post('/entra/settings', [Admin\EntraController::class, 'settings'])->name('entra.settings');
            Route::post('/entra/run', [Admin\EntraController::class, 'run'])->name('entra.run');
        });
    });
});
