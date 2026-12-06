<?php

declare(strict_types=1);

use App\Http\Controllers\FactoryResetController;
use App\Http\Controllers\RequestLogEntryPageController;
use App\Http\Controllers\ResetSettingsPageController;
use App\Http\Controllers\SaveSettingsPageController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SwitchSettingsGroupPageController;
use App\Http\Navigation\DeclaredPageCatalogue;
use App\Http\Settings\SettingsOwnerCheck;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('settings', SettingsController::class)
        ->name('settings.settings')
        ->middleware('journal.check:'.SettingsOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    // Each group of services and the log of one service open by their own addresses inside the services section.
    Route::get('settings/services/{group}', SettingsController::class)
        ->name('settings.service-group')
        ->whereIn('group', ['engine', 'agents'])
        ->defaults('section', 'services')
        ->middleware('journal.check:'.SettingsOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('settings/services/{group}/{service}', SettingsController::class)
        ->name('settings.service')
        ->whereIn('group', ['engine', 'agents'])
        ->defaults('section', 'services')
        ->middleware('journal.check:'.SettingsOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    // The services, the request log and each group of settings open by their own addresses; Setups is a page of its
    // own under settings/.
    Route::get('settings/services', SettingsController::class)
        ->name('settings.services')
        ->defaults('section', 'services')
        ->middleware('journal.check:'.SettingsOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('settings/request-log', SettingsController::class)
        ->name('settings.request-log')
        ->defaults('section', 'request-log')
        ->middleware('journal.check:'.SettingsOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('settings/request-log/{entry}', RequestLogEntryPageController::class)
        ->name('settings.request-entry')
        ->middleware('journal.check:'.SettingsOwnerCheck::class)
        ->defaults('section', 'request-log')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true)
        ->whereUlid('entry');
    Route::get('settings/system', SettingsController::class)
        ->name('settings.system')
        ->defaults('section', 'system')
        ->middleware('journal.check:'.SettingsOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::post('settings/factory-reset', FactoryResetController::class)
        ->name('settings.factory-reset')
        ->middleware('journal.check:'.SettingsOwnerCheck::class);
    Route::get('settings/{settingGroup}', SettingsController::class)
        ->name('settings.group')
        ->where('settingGroup', '(?!setups$)[A-Za-z0-9_.-]+')
        ->middleware('journal.check:'.SettingsOwnerCheck::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::post('settings/save', SaveSettingsPageController::class)
        ->name('settings.save')
        ->middleware('journal.check:'.SettingsOwnerCheck::class);
    Route::post('settings/reset', ResetSettingsPageController::class)
        ->name('settings.reset')
        ->middleware('journal.check:'.SettingsOwnerCheck::class);
    Route::post('settings/switch', SwitchSettingsGroupPageController::class)
        ->name('settings.switch')
        ->middleware('journal.check:'.SettingsOwnerCheck::class);
});
