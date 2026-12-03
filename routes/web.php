<?php

use App\Http\Controllers\CheckInController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\EventAdminController;
use App\Http\Controllers\EventCoverController;
use App\Http\Controllers\EventWorkspaceController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Controllers\WorkspaceFaviconController;
use App\Http\Middleware\EnsureCompanyAccess;
use Illuminate\Support\Facades\Route;

Route::get('/', [SessionController::class, 'create'])->name('login');
Route::get('branding/icon', [WorkspaceFaviconController::class, 'show'])->name('platform.branding.icon');
Route::post('login', [SessionController::class, 'store'])->middleware('throttle:sign-in')->name('login.store');

// Super Admin routes manage companies and events across the platform.
Route::prefix('platform')->name('platform.')->middleware(['auth', 'can:manage-companies', 'cache.headers:no_store'])->group(function () {
    Route::get('/', [WorkspaceController::class, 'platform'])->name('dashboard');
    Route::get('branding', [WorkspaceFaviconController::class, 'edit'])->name('branding.edit');
    Route::post('branding', [WorkspaceFaviconController::class, 'update'])->name('branding.update');
    Route::delete('branding', [WorkspaceFaviconController::class, 'destroy'])->name('branding.destroy');
    Route::post('logout', [SessionController::class, 'destroy'])->name('logout');
    Route::get('companies', [CompanyController::class, 'index'])->name('companies.index');
    Route::post('companies', [CompanyController::class, 'store'])->name('companies.store');
    Route::get('companies/{company}', [CompanyController::class, 'show'])->name('companies.show');
    Route::patch('companies/{company}/event-access', [CompanyController::class, 'updateEvents'])->name('companies.events.update');

    Route::get('events', [EventAdminController::class, 'index'])->name('events.index');
    Route::get('events/new', [EventAdminController::class, 'create'])->name('events.create');
    Route::post('events', [EventAdminController::class, 'store'])->name('events.store');

    Route::prefix('companies/{company}')->scopeBindings()->group(function () {
        Route::get('events/{event}/edit', [EventAdminController::class, 'edit'])->name('events.edit');
        Route::patch('events/{event}', [EventAdminController::class, 'update'])->name('events.update');
        Route::get('events/{event}/preview', [EventAdminController::class, 'preview'])->name('events.preview');
        Route::post('events/{event}/cover', [EventCoverController::class, 'update'])->name('events.cover');
        Route::get('events/{event}/view/{section}', [EventWorkspaceController::class, 'show'])->where('section', 'events|attendees|passes')->name('events.show');
        Route::get('check-in', [CheckInController::class, 'index'])->name('check-in.index');
        Route::post('check-in', [CheckInController::class, 'store'])->name('check-in.store');
    });
});

Route::prefix('c/{company}')->name('company.')->scopeBindings()->group(function () {
    Route::get('login', [SessionController::class, 'create'])->name('login');
    Route::get('branding/icon', [WorkspaceFaviconController::class, 'show'])->name('branding.icon');
    Route::post('login', [SessionController::class, 'store'])->middleware('throttle:sign-in')->name('login.store');

    Route::middleware([EnsureCompanyAccess::class, 'cache.headers:no_store'])->group(function () {
        Route::get('/', [WorkspaceController::class, 'show'])->name('dashboard');
        Route::prefix('branding')->name('branding.')->middleware('can:manage-staff')->group(function () {
            Route::get('/', [WorkspaceFaviconController::class, 'edit'])->name('edit');
            Route::post('/', [WorkspaceFaviconController::class, 'update'])->name('update');
            Route::delete('/', [WorkspaceFaviconController::class, 'destroy'])->name('destroy');
        });
        Route::post('logout', [SessionController::class, 'destroy'])->name('logout');
        // Check-in stays available to entry-only staff. Event workspace data has its own gate.
        Route::get('check-in', [CheckInController::class, 'index'])->name('check-in.index');
        Route::post('check-in', [CheckInController::class, 'store'])->name('check-in.store');

        Route::middleware('can:view-event-workspace')->group(function () {
            Route::post('events/{event}/cover', [EventCoverController::class, 'update'])->name('events.cover');
            Route::get('{section}', [EventWorkspaceController::class, 'index'])->where('section', 'events|attendees|passes')->name('events.index');
            Route::get('events/{event}/view/{section}', [EventWorkspaceController::class, 'show'])->where('section', 'events|attendees|passes')->name('events.show');
        });

        Route::prefix('staff')->name('staff.')->middleware('can:manage-staff')->group(function () {
            Route::get('/', [StaffController::class, 'index'])->name('index');
            Route::post('/', [StaffController::class, 'store'])->name('store');
            Route::get('{staff}/edit', [StaffController::class, 'edit'])->whereNumber('staff')->name('edit');
            Route::patch('{staff}', [StaffController::class, 'update'])->whereNumber('staff')->name('update');
        });
    });
});

// Public registration, with event slugs scoped to their company.
Route::prefix('r/{company}')->name('registration.')->scopeBindings()->group(function () {
    Route::get('/', [RegistrationController::class, 'index'])->name('index');
    Route::get('{event}', [RegistrationController::class, 'create'])->name('create');
    Route::get('{event}/cover', [EventCoverController::class, 'show'])->name('cover');
    Route::post('{event}', [RegistrationController::class, 'store'])->middleware('throttle:120,1')->name('store');
    Route::get('{event}/pass/{reference}', [RegistrationController::class, 'pass'])
        ->where('reference', '[a-f0-9]{32}')->name('pass');
    Route::get('{event}/pass/{reference}/qr', [RegistrationController::class, 'qr'])
        ->where('reference', '[a-f0-9]{32}')->name('qr');
});
