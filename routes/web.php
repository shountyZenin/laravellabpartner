<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Partner;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [LoginController::class, 'showLogin'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:30,15');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware(['auth', 'role:collection_center'])
    ->prefix('dashboard')
    ->name('partner.')
    ->group(function () {
        Route::get('/', [Partner\DashboardController::class, 'index'])->name('dashboard');

        Route::get('/profile', [Partner\ProfileController::class, 'show'])
            ->name('profile')
            ->middleware('permission:centers.view_own');

        Route::get('/tests', [Partner\TestCatalogController::class, 'index'])
            ->name('tests.index')
            ->middleware('permission:tests.view');

        Route::prefix('bookings')->name('bookings.')->group(function () {
            Route::get('/', [Partner\BookingController::class, 'index'])
                ->name('index')
                ->middleware('permission:bookings.view_own');

            Route::get('/create', [Partner\BookingController::class, 'create'])
                ->name('create')
                ->middleware('permission:bookings.create');

            Route::post('/', [Partner\BookingController::class, 'store'])
                ->name('store')
                ->middleware('permission:bookings.create');

            Route::get('/{booking}', [Partner\BookingController::class, 'show'])
                ->name('show')
                ->middleware('permission:bookings.view_own');

            Route::post('/{booking}/collect', [Partner\BookingController::class, 'markCollected'])
                ->name('collect')
                ->middleware('permission:bookings.update_own');

            Route::post('/{booking}/cancel', [Partner\BookingController::class, 'cancel'])
                ->name('cancel')
                ->middleware('permission:bookings.cancel_own');
        });
    });

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::get('/change-password', [Admin\ChangePasswordController::class, 'edit'])->name('change-password');
        Route::post('/change-password', [Admin\ChangePasswordController::class, 'update'])->name('change-password.update');

        Route::prefix('bookings')->name('bookings.')->group(function () {
            Route::get('/', [Admin\BookingController::class, 'index'])->name('index');
            Route::get('/{booking}', [Admin\BookingController::class, 'show'])->name('show');
            Route::post('/{booking}/status', [Admin\BookingController::class, 'updateStatus'])->name('status');
        });

        Route::resource('centers', Admin\CenterController::class);
        Route::get('centers/{center}/prices', [Admin\CenterController::class, 'prices'])->name('centers.prices');
        Route::post('centers/{center}/prices', [Admin\CenterController::class, 'updatePrices'])->name('centers.prices.update');
        Route::post('centers/{center}/reset-password', [Admin\CenterController::class, 'resetPassword'])->name('centers.reset-password');

        Route::resource('masters/categories', Admin\CategoryController::class)->names('categories');
        Route::resource('masters/sample-types', Admin\SampleTypeController::class)->names('sample-types');
        Route::resource('masters/tube-types', Admin\TubeTypeController::class)->names('tube-types');
        Route::resource('masters/tests', Admin\TestController::class)->names('tests');

        Route::get('roles', [Admin\RbacController::class, 'index'])->name('roles.index');
        Route::put('roles/{role}/permissions', [Admin\RbacController::class, 'updatePermissions'])->name('roles.permissions');
    });
