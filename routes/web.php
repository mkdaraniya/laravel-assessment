<?php

use App\Http\Controllers\BulkImportController;
use App\Http\Controllers\DiscountTestController;
use App\Http\Controllers\ImageUploadController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Route::get('discount', [DiscountTestController::class, 'index'])
    ->name('discounts.index');

Route::post('/discounts/test', [DiscountTestController::class, 'discountTest'])
    ->name('discounts.test');


// Bulk Import Routes
Route::get('/import', [BulkImportController::class, 'show'])->name('import.show');
Route::post('/import/users', [BulkImportController::class, 'importUsers'])->name('import.users');
Route::get('/import/status/{importLogId}', [BulkImportController::class, 'getImportStatus'])->name('import.status');
Route::get('/import/sample-csv', [BulkImportController::class, 'downloadSampleCsv'])->name('import.sample');

// Image Upload Routes
Route::get('/upload', [ImageUploadController::class, 'show'])->name('upload.show');
Route::post('/upload/initialize', [ImageUploadController::class, 'initializeUpload'])->name('upload.initialize');
Route::post('/upload/{sessionId}/chunk', [ImageUploadController::class, 'uploadChunk'])->name('upload.chunk');
Route::post('/upload/{sessionId}/complete', [ImageUploadController::class, 'completeUpload'])->name('upload.complete');
Route::get('/upload/{sessionId}/status', [ImageUploadController::class, 'getUploadStatus'])->name('upload.status');
