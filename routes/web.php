<?php

use App\Http\Controllers\DiscountTestController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Route::get('discount', [DiscountTestController::class, 'index'])
    ->name('discounts.index');

Route::post('/discounts/test', [DiscountTestController::class, 'discountTest'])
    ->name('discounts.test');
