<?php

use App\Http\Controllers\StoreController;
use Illuminate\Support\Facades\Route;

// HALAMAN UMUM: katalog dan detail produk.
Route::get('/', [StoreController::class, 'home'])->name('home');
Route::get('/product/{product}', [StoreController::class, 'product'])->name('product');

// AUTENTIKASI: satu form login untuk semua role dan registrasi pembeli.
Route::get('/login', [StoreController::class, 'login'])->name('login');
Route::post('/login', [StoreController::class, 'authenticate'])->middleware('throttle:6,1')->name('login.post');
Route::get('/forgot-password', [StoreController::class, 'forgotPassword'])->name('password.request');
Route::post('/forgot-password', [StoreController::class, 'sendPasswordResetLink'])->middleware('throttle:6,1')->name('password.email');
Route::get('/reset-password/{token}', [StoreController::class, 'resetPassword'])->name('password.reset');
Route::post('/reset-password', [StoreController::class, 'updatePassword'])->middleware('throttle:6,1')->name('password.update');
Route::view('/register/pembeli', 'register')->name('customer.register.form');
Route::post('/register/pembeli', [StoreController::class, 'registerCustomer'])->middleware('throttle:6,1')->name('customer.register');
Route::post('/logout', [StoreController::class, 'logout'])->name('logout');

// KERANJANG DAN PEMBAYARAN: hanya pembeli yang sudah masuk dapat bertransaksi.
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::get('/orders', [StoreController::class, 'customerOrders'])->name('customer.orders');
    Route::get('/cart', [StoreController::class, 'cart'])->name('cart');
    Route::post('/cart/{product}', [StoreController::class, 'addCart'])->name('cart.add');
    Route::patch('/cart/{product}', [StoreController::class, 'updateCart'])->name('cart.update');
    Route::delete('/cart/{product}', [StoreController::class, 'removeCart'])->name('cart.remove');
    Route::post('/checkout', [StoreController::class, 'checkout'])->name('checkout');
    Route::get('/payment/{order}', [StoreController::class, 'payment'])->name('payment');
});
Route::middleware('auth')->get('/receipt/{order}', [StoreController::class, 'receipt'])->name('receipt');

// DASHBOARD: hak akses pengguna dibatasi oleh middleware role.
Route::get('/dashboard', [StoreController::class, 'dashboard'])->name('dashboard');
Route::middleware('auth')->group(function () {
    // ADMIN: mengelola pesanan, produk, dan stok.
    Route::middleware('role:admin')->group(function () {
        Route::post('/orders/{order}/status', [StoreController::class, 'orderStatus'])->name('orders.status');
        Route::post('/products', [StoreController::class, 'createProduct'])->name('products.create');
        Route::put('/products/{product}', [StoreController::class, 'editProduct'])->name('products.edit');
        Route::delete('/products/{product}', [StoreController::class, 'deleteProduct'])->name('products.delete');
        Route::post('/products/{product}/stock', [StoreController::class, 'stock'])->name('products.stock');
    });
    Route::middleware('role:admin')->group(function () {
        Route::get('/orders/{order}/receipt/print', [StoreController::class, 'printReceipt'])->name('orders.receipt.print');
    });
});
