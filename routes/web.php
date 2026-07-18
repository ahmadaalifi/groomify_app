<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DuitkuController;
use App\Http\Controllers\GroomifyController;
use App\Http\Controllers\XenditController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])->name('login.store');
    Route::get('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/register', [AuthController::class, 'persist'])->name('register.store');
});

Route::controller(GroomifyController::class)->group(function (): void {
    Route::get('/', 'home')->name('home');
    Route::get('/booking/services', 'services')->name('booking.services');
    Route::post('/booking/services/{service}/select', 'selectService')->name('booking.services.select');
    Route::get('/booking/capsters', 'capsters')->name('booking.capsters');
    Route::post('/booking/capsters/{barber}/select', 'selectCapster')->name('booking.capsters.select');
});

Route::post('/webhooks/duitku', [DuitkuController::class, 'webhook'])->name('duitku.webhook');
Route::get('/payments/duitku/return', [DuitkuController::class, 'return'])->name('duitku.return');
Route::post('/webhooks/xendit', [XenditController::class, 'webhook'])->name('xendit.webhook');
Route::get('/payments/xendit/return', [XenditController::class, 'return'])->name('xendit.return');

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'destroy'])->name('logout');

    Route::controller(GroomifyController::class)->group(function (): void {
        Route::get('/dashboard', 'dashboard')->name('dashboard');
        Route::get('/booking/schedule', 'schedule')->name('booking.schedule');
        Route::post('/booking/schedule', 'saveSchedule')->name('booking.schedule.store');
        Route::get('/booking/payment', 'payment')->name('booking.payment');
        Route::post('/booking/payment/confirm', 'confirmPayment')->name('booking.payment.confirm');
        Route::get('/reservations/current', 'reservation')->name('reservations.current');
        Route::get('/reservations/{reservation}', 'showReservation')->name('reservations.show');
        Route::get('/reservations/{reservation}/review', 'createReview')->name('reservations.review.create');
        Route::post('/reservations/{reservation}/review', 'storeReview')->name('reservations.review.store');
        Route::get('/history', 'history')->name('history.index');
        Route::get('/profile', 'profile')->name('profile.show');
    });
});
