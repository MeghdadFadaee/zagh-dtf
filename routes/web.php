<?php

use App\Http\Controllers\CustomerController;
use App\Http\Controllers\StudioController;
use App\Http\Controllers\SupportAttachmentController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:web')->group(function (): void {
    Route::get('/studio/store/support/attachments/{attachment}', [SupportAttachmentController::class, 'staff'])
        ->whereNumber('attachment')->name('studio.support.attachment');
    Route::get('/studio/store/orders/{order}/receipt', [CustomerController::class, 'staffReceipt'])
        ->name('studio.order.receipt');
    Route::get('/studio/preview/{id}/{locale}', [StudioController::class, 'draft'])
        ->whereNumber('id')->whereIn('locale', ['fa', 'en'])->name('studio.preview');
    Route::get('/studio/preview/{id}/{file}/image', [StudioController::class, 'draftArt'])
        ->whereNumber('id')->name('studio.preview-art');
    Route::get('/studio/collection-covers/{id}/{file}', [StudioController::class, 'draftCollectionCover'])
        ->whereNumber('id')->name('studio.collection-cover');
});
