<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\CronController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public website
|--------------------------------------------------------------------------
*/
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/book', [SiteController::class, 'book'])->name('book');
Route::post('/book', [SiteController::class, 'store'])->middleware('throttle:10,1')->name('book.store');
Route::get('/booking/{token}', [SiteController::class, 'manage'])->name('booking.manage');
Route::post('/booking/{token}/cancel', [SiteController::class, 'cancel'])->name('booking.cancel');
Route::post('/booking/{token}/reschedule', [SiteController::class, 'reschedule'])->name('booking.reschedule');
Route::get('/cron/reminders', [CronController::class, 'reminders'])->middleware('throttle:10,1')->name('cron.reminders');

// JSON availability endpoints for the booking wizard
Route::prefix('availability')->name('availability.')->middleware('throttle:120,1')->group(function () {
    Route::get('staff', [AvailabilityController::class, 'staff'])->name('staff');
    Route::get('dates', [AvailabilityController::class, 'dates'])->name('dates');
    Route::get('slots', [AvailabilityController::class, 'slots'])->name('slots');
});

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
    Route::get('calendar', Admin\CalendarController::class)->name('calendar');

    // Bookings (stylists see only their own, enforced in the controller)
    Route::get('bookings', [Admin\BookingController::class, 'index'])->name('bookings.index');
    Route::get('bookings/create', [Admin\BookingController::class, 'create'])->name('bookings.create');
    Route::post('bookings', [Admin\BookingController::class, 'store'])->name('bookings.store');
    Route::get('bookings/{booking}', [Admin\BookingController::class, 'show'])->name('bookings.show');
    Route::patch('bookings/{booking}/status', [Admin\BookingController::class, 'updateStatus'])->name('bookings.status');
    Route::get('bookings/{booking}/reschedule', [Admin\BookingController::class, 'editTime'])->name('bookings.reschedule');
    Route::put('bookings/{booking}/reschedule', [Admin\BookingController::class, 'reschedule'])->name('bookings.reschedule.update');

    // Front desk: customers & checkout
    Route::middleware('role:owner,receptionist')->group(function () {
        Route::get('customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/{customer}', [Admin\CustomerController::class, 'show'])->name('customers.show');
        Route::put('customers/{customer}', [Admin\CustomerController::class, 'update'])->name('customers.update');

        Route::get('invoices', [Admin\InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('bookings/{booking}/checkout', [Admin\InvoiceController::class, 'create'])->name('invoices.create');
        Route::post('bookings/{booking}/checkout', [Admin\InvoiceController::class, 'store'])->name('invoices.store');
        Route::get('invoices/{invoice}', [Admin\InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('invoices/{invoice}/print', [Admin\InvoiceController::class, 'print'])->name('invoices.print');
        Route::post('invoices/{invoice}/payments', [Admin\InvoiceController::class, 'addPayment'])->name('invoices.payments.store');
        Route::post('invoices/{invoice}/void', [Admin\InvoiceController::class, 'void'])->name('invoices.void');
    });

    // Owner only: reports & salon setup
    Route::middleware('role:owner')->group(function () {
        Route::get('reports', [Admin\ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export/{type}', [Admin\ReportController::class, 'export'])->name('reports.export');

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

        Route::get('website', [Admin\WebsiteController::class, 'edit'])->name('website.edit');
        Route::post('website/testimonials', [Admin\WebsiteController::class, 'storeTestimonial'])->name('testimonials.store');
        Route::patch('website/testimonials/{testimonial}', [Admin\WebsiteController::class, 'toggleTestimonial'])->name('testimonials.toggle');
        Route::delete('website/testimonials/{testimonial}', [Admin\WebsiteController::class, 'destroyTestimonial'])->name('testimonials.destroy');
        Route::post('website/gallery', [Admin\WebsiteController::class, 'storeImage'])->name('gallery.store');
        Route::delete('website/gallery/{image}', [Admin\WebsiteController::class, 'destroyImage'])->name('gallery.destroy');
    });
});
