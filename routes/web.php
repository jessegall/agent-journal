<?php

declare(strict_types=1);

use App\Http\Controllers\HomeController;
use App\Http\Controllers\Hooks\HookController;
use App\Http\Controllers\Setup\CreateFirstUserController;
use App\Http\Controllers\Setup\SetupPageController;
use App\Http\Controllers\SignIn\SignInController;
use App\Http\Controllers\SignIn\SignInPageController;
use App\Http\Controllers\SignIn\SignOutController;
use App\Http\Middleware\SendToSetupWithoutUser;
use App\Http\Pages\NotFoundPage;
use App\Http\Pages\Settings\SettingsPage;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Support\Facades\Route;

Route::get('/login', SignInPageController::class)->middleware(['guest', SendToSetupWithoutUser::class])->name('login');
Route::post('/login', SignInController::class)->middleware('guest')->name('login.store');
Route::post('/logout', SignOutController::class)->middleware('auth')->name('logout');
Route::page('/settings', SettingsPage::class)->middleware('auth')->name('settings');
Route::get('/setup', SetupPageController::class)->middleware('guest')->name('setup');
Route::post('/setup', CreateFirstUserController::class)->middleware('guest')->name('setup.store');
Route::post('/hooks/{provider}', HookController::class)->withoutMiddleware([PreventRequestForgery::class])->name('hooks');
Route::get('/', HomeController::class)->middleware('auth')->name('home');
Route::fallback(NotFoundPage::class)->middleware('auth');
