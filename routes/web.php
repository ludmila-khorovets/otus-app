<?php

use App\Http\Controllers\Admin\BookingController as AdminBookingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\HallController as AdminHallController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\HallController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::get('/', HomeController::class)->name('home');

Route::controller(HallController::class)->group(function () {
    Route::get('/halls', 'index')->name('halls');
    Route::get('/halls/{id}', 'show')->name('halls.show');
});

Route::middleware(['auth', 'verified'])->group(function () {

    Route::get('/book', [BookingController::class, 'index'])->name('book');
    Route::post('/book', [BookingController::class, 'store'])->name('book.store');
    Route::delete('/book/{booking}', [BookingController::class, 'cancel'])->name('book.cancel');

    Route::delete('/destroy/{comment}', [CommentController::class, 'destroy'])->name('comment.destroy');

    Route::get('/api/booked-slots', [BookingController::class, 'getBookingSlots'])->name('api.booked-slots');
});

Route::middleware(['auth', 'verified', 'can:admin-panel'])->name('admin.')->prefix('admin')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/bookings', [AdminBookingController::class, 'index'])->name('bookings.index');
    Route::patch('/bookings/{booking}/status', [AdminBookingController::class, 'statusUpdate'])->name('booking.status');
    Route::resource('halls', AdminHallController::class);
});

require __DIR__ . '/auth.php';
