<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website
|--------------------------------------------------------------------------
*/
Route::get('/', fn () => view('welcome'))->name('home');

/*
|--------------------------------------------------------------------------
| Staff authentication
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:20,1')->name('login.store');
});
Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Admin panel
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->middleware(['auth', 'active'])->group(function () {
    Route::get('/', Admin\DashboardController::class)->name('dashboard');

    // Owner only: salon setup
    Route::middleware('role:owner')->group(function () {
        Route::resource('services', Admin\ServiceController::class)->except('show');
        Route::post('service-categories', [Admin\ServiceController::class, 'storeCategory'])->name('service-categories.store');

        Route::resource('staff', Admin\StaffController::class)->except(['show', 'destroy'])->parameters(['staff' => 'staff']);
        Route::post('staff/{staff}/time-off', [Admin\StaffController::class, 'storeTimeOff'])->name('staff.time-off.store');
        Route::delete('staff/{staff}/time-off/{timeOff}', [Admin\StaffController::class, 'destroyTimeOff'])->name('staff.time-off.destroy');

        Route::get('opening-hours', [Admin\BusinessHourController::class, 'edit'])->name('hours.edit');
        Route::put('opening-hours', [Admin\BusinessHourController::class, 'update'])->name('hours.update');
        Route::post('closures', [Admin\BusinessHourController::class, 'storeHoliday'])->name('closures.store');
        Route::delete('closures/{holiday}', [Admin\BusinessHourController::class, 'destroyHoliday'])->name('closures.destroy');

        Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');

        Route::resource('users', Admin\UserController::class)->except(['show', 'destroy']);
    });
});
