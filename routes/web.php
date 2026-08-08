<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DuitkuController;
use App\Http\Controllers\GroomifyController;
use App\Http\Controllers\XenditController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
    Route::get('/forgot-password', [AuthController::class, 'forgotPassword'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'resetPassword'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'updatePassword'])->name('password.update');
    Route::get('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/register', [AuthController::class, 'persist'])->name('register.store');
});

Route::controller(GroomifyController::class)->group(function (): void {
    Route::get('/disc/{theme}', 'switchTheme')->name('theme.switch');
    Route::get('/', 'home')->name('home');
    Route::get('/live-status', 'liveStatus')->name('live-status');
    Route::get('/booking/services', 'services')->name('booking.services');
    Route::get('/booking/availability', 'bookingAvailability')->name('booking.availability');
    Route::post('/booking', 'submitBooking')->name('booking.store');
    Route::post('/booking/reserve', 'submitBooking')->name('booking.reserve');
    Route::post('/booking/services/{service}/select', 'selectService')->name('booking.services.select');
    Route::get('/booking/capsters', 'capsters')->name('booking.capsters');
    Route::post('/booking/capsters/{barber}/select', 'selectCapster')->name('booking.capsters.select');
});

Route::post('/webhooks/duitku', [DuitkuController::class, 'webhook'])->name('duitku.webhook');
Route::get('/payments/duitku/return', [DuitkuController::class, 'return'])->name('duitku.return');
Route::post('/webhooks/xendit', [XenditController::class, 'webhook'])->name('xendit.webhook');
Route::get('/payments/xendit/return', [XenditController::class, 'return'])->name('xendit.return');

Route::middleware(['auth', 'no-cache'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::controller(GroomifyController::class)->group(function (): void {
        Route::redirect('/dashboard', '/')->name('dashboard');
        Route::get('/booking/schedule', 'schedule')->name('booking.schedule');
        Route::post('/booking/schedule', 'saveSchedule')->name('booking.schedule.store');
        Route::match(['GET', 'POST'], '/booking/payment', 'currentPayment')->name('booking.payment');
        Route::match(['GET', 'POST'], '/booking/payment/continue', 'confirmCurrentPayment')->name('booking.payment.confirm.current');
        Route::match(['GET', 'POST'], '/booking/payment/cancel', 'cancelCurrentPayment')->name('booking.payment.cancel.current');
        Route::get('/booking/payment/{reservation}', 'payment')->name('booking.payment.show');
        Route::match(['GET', 'POST'], '/booking/payment/{reservation}/continue', 'confirmPayment')->name('booking.payment.confirm');
        Route::match(['GET', 'POST'], '/booking/payment/{reservation}/cancel', 'cancelPayment')->name('booking.payment.cancel');
        Route::get('/reservations/current', 'reservation')->name('reservations.current');
        Route::get('/reservations/{reservation}/payment', 'payment')->name('reservations.payment');
        Route::match(['GET', 'POST'], '/reservations/{reservation}/payment/confirm', 'confirmPayment')->name('reservations.payment.confirm');
        Route::match(['GET', 'POST', 'DELETE'], '/reservations/{reservation}/cancel', 'cancelPayment')->name('reservations.cancel');
        Route::get('/reservations/{reservationId}', 'showReservation')->name('reservations.show');
        Route::get('/reservations/{reservationId}/review', 'createReview')->name('reservations.review.create');
        Route::post('/reservations/{reservationId}/review', 'storeReview')->name('reservations.review.store');
        Route::get('/history', 'history')->name('history.index');
        Route::get('/profile', 'profile')->name('profile.show');
    });

    Route::middleware('admin')->prefix('admin')->name('admin.')->controller(AdminController::class)->group(function (): void {
        Route::get('/', 'dashboard')->name('dashboard');
        Route::get('/reservations', 'reservations')->name('reservations.index');
        Route::get('/reservations/{reservation}', 'showReservation')->name('reservations.show');
        Route::patch('/reservations/{reservation}/status', 'updateReservationStatus')->name('reservations.status');
        Route::get('/services', 'services')->name('services.index');
        Route::get('/services/create', 'createService')->name('services.create');
        Route::post('/services', 'storeService')->name('services.store');
        Route::get('/services/{service}/edit', 'editService')->name('services.edit');
        Route::patch('/services/{service}', 'updateService')->name('services.update');
        Route::delete('/services/{service}', 'destroyService')->name('services.destroy');
        Route::get('/barbers', 'barbers')->name('barbers.index');
        Route::get('/barbers/create', 'createBarber')->name('barbers.create');
        Route::post('/barbers', 'storeBarber')->name('barbers.store');
        Route::get('/barbers/{barber}/edit', 'editBarber')->name('barbers.edit');
        Route::patch('/barbers/{barber}', 'updateBarber')->name('barbers.update');
        Route::delete('/barbers/{barber}', 'destroyBarber')->name('barbers.destroy');
        Route::get('/customers', 'customers')->name('customers.index');
        Route::get('/customers/create', 'createCustomer')->name('customers.create');
        Route::post('/customers', 'storeCustomer')->name('customers.store');
        Route::get('/customers/{customer}/edit', 'editCustomer')->name('customers.edit');
        Route::patch('/customers/{customer}', 'updateCustomer')->name('customers.update');
        Route::delete('/customers/{customer}', 'destroyCustomer')->name('customers.destroy');
    });
});
