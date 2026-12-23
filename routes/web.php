<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Api;
use App\Http\Controllers\AppController;
use App\Http\Middleware\RestrictAdminIp;
use Illuminate\Support\Facades\Route;

// Public app
Route::get('/', [AppController::class, 'index'])->name('home');
Route::get('/w/{code}', [AppController::class, 'show'])->where('code', '[A-Za-z0-9]{6,16}')->name('wish.show');

// JSON API used by the app (CSRF-protected via the token injected into the page)
Route::prefix('api')->group(function () {
    Route::get('tree', [Api\WishController::class, 'tree'])->middleware('throttle:60,1');
    Route::post('wishes', [Api\WishController::class, 'store'])->middleware('throttle:20,1');
    Route::post('leads', [Api\LeadController::class, 'store'])->middleware('throttle:10,1');
});

// Admin panel
Route::prefix('admin')->name('admin.')->middleware(RestrictAdminIp::class)->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', [Admin\AuthController::class, 'show'])->name('login');
        Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:20,1');
    });

    Route::middleware('auth')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::get('leads', [Admin\LeadController::class, 'index'])->name('leads.index');
        Route::get('leads/export', [Admin\LeadController::class, 'export'])->name('leads.export');
        Route::get('leads/{lead}', [Admin\LeadController::class, 'show'])->name('leads.show');
        Route::put('leads/{lead}', [Admin\LeadController::class, 'update'])->name('leads.update');
        Route::delete('leads/{lead}', [Admin\LeadController::class, 'destroy'])->name('leads.destroy');
        Route::get('wishes', [Admin\WishController::class, 'index'])->name('wishes.index');
        Route::post('wishes/{wish}/toggle', [Admin\WishController::class, 'toggle'])->name('wishes.toggle');
        Route::delete('wishes/{wish}', [Admin\WishController::class, 'destroy'])->name('wishes.destroy');
        Route::get('settings', [Admin\SettingsController::class, 'edit'])->name('settings');
        Route::put('settings', [Admin\SettingsController::class, 'update']);
        Route::resource('users', Admin\UserController::class)->except('show');
        Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');
    });
});
