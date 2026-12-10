<?php

declare(strict_types=1);

use App\Deprecated\Http\Controllers\FactoryResetController;
use App\Deprecated\Http\Controllers\RequestLogEntryPageController;
use App\Deprecated\Http\Controllers\ResetSettingsPageController;
use App\Deprecated\Http\Controllers\SaveSettingsPageController;
use App\Deprecated\Http\Controllers\SettingsController;
use App\Deprecated\Http\Controllers\SwitchSettingsGroupPageController;
use App\Deprecated\Http\Navigation\DeclaredPageCatalogue;
use App\Deprecated\Records\Models\SettingsRecord;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])->group(function (): void {
    Route::get('settings', SettingsController::class)
        ->name('settings.settings')
        ->middleware('can:edit,'.SettingsRecord::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    // Each group of services and the log of one service open by their own addresses inside the services section.
    Route::get('settings/services/{group}', SettingsController::class)
        ->name('settings.service-group')
        ->whereIn('group', ['engine', 'agents'])
        ->defaults('section', 'services')
        ->middleware('can:edit,'.SettingsRecord::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('settings/services/{group}/{service}', SettingsController::class)
        ->name('settings.service')
        ->whereIn('group', ['engine', 'agents'])
        ->defaults('section', 'services')
        ->middleware('can:edit,'.SettingsRecord::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    // The services, the request log and each group of settings open by their own addresses; Setups is a page of its
    // own under settings/.
    Route::get('settings/services', SettingsController::class)
        ->name('settings.services')
        ->defaults('section', 'services')
        ->middleware('can:edit,'.SettingsRecord::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::get('settings/request-log', SettingsController::class)
        ->name('settings.request-log')
        ->defaults('section', 'request-log')
        ->middleware('can:edit,'.SettingsRecord::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);

    Route::get('settings/request-log/{entry}', RequestLogEntryPageController::class)
        ->name('settings.request-entry')
        ->middleware('can:edit,'.SettingsRecord::class)
        ->defaults('section', 'request-log')
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true)
        ->whereUlid('entry');
    Route::get('settings/system', SettingsController::class)
        ->name('settings.system')
        ->defaults('section', 'system')
        ->middleware('can:edit,'.SettingsRecord::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::post('settings/factory-reset', FactoryResetController::class)
        ->name('settings.factory-reset')
        ->middleware('can:edit,'.SettingsRecord::class);
    Route::get('settings/{settingGroup}', SettingsController::class)
        ->name('settings.group')
        ->where('settingGroup', '(?!setups$)[A-Za-z0-9_.-]+')
        ->middleware('can:edit,'.SettingsRecord::class)
        ->defaults(DeclaredPageCatalogue::PAGE_MARK, true);
    Route::post('settings/save', SaveSettingsPageController::class)
        ->name('settings.save')
        ->middleware('can:edit,'.SettingsRecord::class);
    Route::post('settings/reset', ResetSettingsPageController::class)
        ->name('settings.reset')
        ->middleware('can:edit,'.SettingsRecord::class);
    Route::post('settings/switch', SwitchSettingsGroupPageController::class)
        ->name('settings.switch')
        ->middleware('can:edit,'.SettingsRecord::class);
});
