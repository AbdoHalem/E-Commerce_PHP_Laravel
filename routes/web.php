<?php

declare(strict_types=1);

use App\Http\Controllers\AddressController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OrderController as AdminOrderController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\OrderController;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

// A failing database must not break the probe via database-backed sessions or cache.
Route::get('/health', function (): Response {
    try {
        DB::select('SELECT 1');

        return response('Healthy', 200, ['Content-Type' => 'text/plain']);
    } catch (Throwable) {
        return response('Unhealthy', 503, ['Content-Type' => 'text/plain']);
    }
})->withoutMiddleware('web')->name('health');

foreach (['product', 'category', 'address', 'order'] as $parameter) {
    Route::pattern($parameter, '[0-9]+');
}

Route::get('/', [CatalogController::class, 'index'])->name('catalog.index');
Route::get('/products/{product}', [CatalogController::class, 'show'])->name('catalog.show');
Route::view('/privacy', 'privacy')->name('privacy');

Route::middleware('guest')->controller(AuthController::class)->group(function (): void {
    Route::get('/login', 'login')->name('login');
    Route::get('/register', 'register')->name('register');
    Route::post('/login', 'authenticate')->middleware('throttle:auth')->name('login.store');
    Route::post('/register', 'store')->middleware('throttle:auth')->name('register.store');
});

Route::prefix('cart')->name('cart.')->controller(CartController::class)->group(function (): void {
    Route::get('/', 'index')->block(15, 15)->name('index');
    Route::middleware('throttle:cart')->group(function (): void {
        Route::post('/{product}', 'add')->block(15, 15)->name('add');
        Route::patch('/{product}', 'update')->block(15, 15)->name('update');
        Route::delete('/{product}', 'remove')->block(15, 15)->name('remove');
    });
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::resource('addresses', AddressController::class)->except('show');
    Route::controller(OrderController::class)->group(function (): void {
        Route::get('/checkout', 'checkout')->block(15, 15)->name('checkout.index');
        Route::post('/checkout', 'store')->middleware('throttle:checkout')->block(15, 15)->name('checkout.store');
        Route::get('/orders', 'index')->name('orders.index');
        Route::get('/orders/{order}', 'show')->name('orders.show');
        Route::patch('/orders/{order}/cancel', 'cancel')->name('orders.cancel');
    });

    Route::prefix('admin')->name('admin.')->middleware('admin')->group(function (): void {
        Route::get('/', DashboardController::class)->name('dashboard');
        Route::resource('products', ProductController::class)->except('show');
        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('orders', AdminOrderController::class)->only('index', 'show');
        Route::patch('/orders/{order}/status', [AdminOrderController::class, 'status'])->name('orders.status');
    });
});
