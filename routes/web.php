<?php

declare(strict_types=1);

use App\Http\Controllers\SignIn\SignInController;
use App\Http\Controllers\SignIn\SignInPageController;
use App\Http\Controllers\SignIn\SignOutController;
use Illuminate\Support\Facades\Route;

Route::get('/login', SignInPageController::class)->middleware('guest')->name('login');
Route::post('/login', SignInController::class)->middleware('guest')->name('login.store');
Route::post('/logout', SignOutController::class)->middleware('auth')->name('logout');
