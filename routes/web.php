<?php

use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\OperatorController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Counter\PosController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Operator\BusController;
use App\Http\Controllers\Operator\CounterController;
use App\Http\Controllers\Operator\RouteController;
use App\Http\Controllers\Operator\StaffController;
use App\Http\Controllers\Operator\TripController;
use App\Http\Controllers\Passenger\BookingController as PassengerBookingController;
use App\Http\Controllers\Public\PaymentController;
use App\Http\Controllers\Public\TripSearchController;
use App\Http\Controllers\Public\TripSeatController;
use Illuminate\Support\Facades\Route;

Route::get('/', [TripSearchController::class, 'home'])->name('home');
Route::get('/trips/search', [TripSearchController::class, 'search'])->name('trips.search');
Route::get('/trips/{trip}/seats', [TripSeatController::class, 'show'])->name('trips.seats');
Route::get('/trips/{trip}/seats/status', [TripSeatController::class, 'status'])->name('trips.seats.status');
Route::post('/trips/{trip}/seats/toggle', [TripSeatController::class, 'toggle'])
    ->middleware('throttle:30,1')
    ->name('trips.seats.toggle');

Route::middleware(['auth'])->group(function () {
    Route::post('/trips/{trip}/hold', [TripSeatController::class, 'hold'])
        ->middleware('throttle:15,1')
        ->name('trips.hold');
    Route::get('/bookings/{booking}/checkout', [TripSeatController::class, 'checkoutPreview'])
        ->name('bookings.checkout');
    Route::post('/bookings/{booking}/pay', [PaymentController::class, 'initiate'])
        ->middleware('throttle:10,1')
        ->name('bookings.pay');
    Route::get('/bookings/{booking}/ticket', [PaymentController::class, 'ticket'])
        ->name('bookings.ticket');
    Route::get('/bookings/{booking}/ticket/pdf', [PaymentController::class, 'downloadPdf'])
        ->name('bookings.ticket.pdf');
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('passenger')->name('passenger.')->middleware('role:passenger')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'passenger'])->name('dashboard');
        Route::get('bookings', [PassengerBookingController::class, 'index'])->name('bookings.index');
        Route::post('bookings/{booking}/cancel', [PassengerBookingController::class, 'cancel'])->name('bookings.cancel');
    });

    Route::prefix('counter')->name('counter.')->middleware('role:counter_master')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'counter'])->name('dashboard');
        Route::get('trips', [PosController::class, 'index'])->name('trips.index');
        Route::get('trips/{trip}/sell', [PosController::class, 'sell'])->name('trips.sell');
        Route::get('trips/{trip}/seats/status', [PosController::class, 'seatStatus'])->name('trips.seats.status');
        Route::post('trips/{trip}/seats/toggle', [PosController::class, 'toggleSeat'])->name('trips.seats.toggle');
        Route::post('trips/{trip}/sell', [PosController::class, 'store'])->name('trips.store');
    });

    Route::prefix('operator')->name('operator.')->middleware('role:operator_admin')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'operator'])->name('dashboard');
        Route::resource('counters', CounterController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('buses', BusController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('routes', RouteController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('trips', TripController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
        Route::post('staff', [StaffController::class, 'store'])->name('staff.store');
        Route::put('staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
    });

    Route::prefix('admin')->name('admin.')->middleware('role:super_admin')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'admin'])->name('dashboard');
        Route::resource('locations', LocationController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('operators', OperatorController::class)->only(['index', 'store', 'update']);
        Route::patch('operators/{operator}/approve', [OperatorController::class, 'approve'])->name('operators.approve');
        Route::patch('operators/{operator}/suspend', [OperatorController::class, 'suspend'])->name('operators.suspend');
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::patch('users/{user}/toggle-active', [UserController::class, 'toggleActive'])->name('users.toggle');
    });
});

require __DIR__.'/settings.php';

Route::prefix('payment/sslcommerz')
    ->name('sslcommerz.')
    ->withoutMiddleware(['web'])
    ->group(function () {
        Route::post('success', [PaymentController::class, 'success'])->name('success');
        Route::post('fail', [PaymentController::class, 'fail'])->name('fail');
        Route::post('cancel', [PaymentController::class, 'cancel'])->name('cancel');
        Route::post('ipn', [PaymentController::class, 'ipn'])->name('ipn');
    });
