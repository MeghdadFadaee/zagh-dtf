<?php

use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerOtpController;
use App\Http\Controllers\SupportAttachmentController;
use App\Http\Middleware\PrivateStore;
use App\Http\Middleware\SetStudioLocale;
use Illuminate\Support\Facades\Route;

foreach (['fa' => '', 'en' => 'en'] as $locale => $prefix) {
    Route::prefix($prefix)->name($locale.'.store.')->middleware([PrivateStore::class, SetStudioLocale::class.':'.$locale])
        ->group(function (): void {
            Route::get('/cart', [CartController::class, 'show'])->name('cart')->block(15, 15);
            Route::get('/cart/preview', [CartController::class, 'preview'])->name('cart.preview')->block(15, 15);
            Route::get('/cart/add/{collection}', [CartController::class, 'confirm'])->whereNumber('collection')->name('cart.confirm')->block(15, 15);
            Route::post('/cart/add/{collection}', [CartController::class, 'add'])->whereNumber('collection')->name('cart.add')->block(15, 15);
            Route::patch('/cart/{collection}', [CartController::class, 'update'])->whereNumber('collection')->name('cart.update')->block(15, 15);
            Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout')->block(15, 15);
            Route::post('/checkout/review', [CheckoutController::class, 'review'])->name('review')->block(15, 15);
            Route::post('/checkout/place', [CheckoutController::class, 'place'])->name('place')->block(15, 15);
            Route::get('/account/login', [CustomerOtpController::class, 'show'])->name('login');
            Route::post('/account/code', [CustomerOtpController::class, 'send'])->name('otp.send')->block(15, 15);
            Route::post('/account/verify', [CustomerOtpController::class, 'verify'])->name('otp.verify')->block(15, 15);

            Route::prefix('account')->middleware('auth:customer')->group(function (): void {
                Route::get('/', [CustomerController::class, 'index'])->name('account');
                Route::get('/profile', [CustomerController::class, 'editProfile'])->name('profile.edit');
                Route::put('/profile', [CustomerController::class, 'profile'])->name('profile');
                Route::post('/logout', [CustomerOtpController::class, 'logout'])->name('logout')->block(15, 15);
                Route::get('/orders', [CustomerController::class, 'orders'])->name('orders');
                Route::get('/orders/{order}', [CustomerController::class, 'order'])->name('order');
                Route::post('/orders/{order}/receipt', [CustomerController::class, 'receipt'])->name('receipt');
                Route::get('/orders/{order}/receipt', [CustomerController::class, 'receiptImage'])->name('receipt.image');
                Route::post('/orders/{order}/cancel', [CustomerController::class, 'cancel'])->name('cancel');
                Route::get('/support/attachments/{attachment}', [SupportAttachmentController::class, 'customer'])
                    ->whereNumber('attachment')->name('support.attachment');
                Route::get('/support', [CustomerController::class, 'support'])->name('support');
                Route::post('/support', [CustomerController::class, 'message'])->name('support.message')->middleware('throttle:10,1');
                Route::post('/orders/{order}/support', [CustomerController::class, 'message'])->name('order.message')->middleware('throttle:10,1');
            });
        });
}
