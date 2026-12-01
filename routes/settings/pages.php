<?php

declare(strict_types=1);

use App\Http\Controllers\ResetSettingsPageController;
use App\Http\Controllers\SaveSettingsPageController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\StartTunnelPageController;
use App\Http\Controllers\StopTunnelPageController;
use App\Http\Controllers\SwitchSettingsGroupPageController;
use App\Navigation\DeclaredPages;
use App\Settings\SettingsOwnerCheck;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('settings', SettingsController::class)
        ->name('settings.settings')
        ->middleware('journal.check:'.SettingsOwnerCheck::class)
        ->defaults(DeclaredPages::PAGE_MARK, true);
    Route::post('settings/save', SaveSettingsPageController::class)
        ->name('settings.save')
        ->middleware('journal.check:'.SettingsOwnerCheck::class);
    Route::post('settings/reset', ResetSettingsPageController::class)
        ->name('settings.reset')
        ->middleware('journal.check:'.SettingsOwnerCheck::class);
    Route::post('settings/switch', SwitchSettingsGroupPageController::class)
        ->name('settings.switch')
        ->middleware('journal.check:'.SettingsOwnerCheck::class);
    Route::post('settings/tunnel/start', StartTunnelPageController::class)
        ->name('settings.tunnel-start')
        ->middleware('journal.check:'.SettingsOwnerCheck::class);
    Route::post('settings/tunnel/stop', StopTunnelPageController::class)
        ->name('settings.tunnel-stop')
        ->middleware('journal.check:'.SettingsOwnerCheck::class);
});
