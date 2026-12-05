<?php

declare(strict_types=1);

use App\Http\Controllers\Setups\ChooseSetupActionController;
use App\Http\Controllers\Setups\ChooseSetupFolderController;
use App\Http\Controllers\Setups\ChooseSetupRepositoryController;
use App\Http\Controllers\Setups\CompleteSetupController;
use App\Http\Controllers\Setups\ConfirmSetupFolderController;
use App\Http\Controllers\Setups\DismissSetupController;
use App\Http\Controllers\Setups\IssueSetupCommandLineController;
use App\Http\Controllers\Setups\OpenSetupController;
use App\Http\Controllers\Setups\RestartSetupController;
use App\Http\Controllers\Setups\SetupsController;
use App\Http\Controllers\Setups\ShowSetupController;
use App\Http\Settings\SettingsOwnerCheck;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user', 'journal.check:'.SettingsOwnerCheck::class])->group(function (): void {
    Route::get('settings/setups', SetupsController::class)->name('settings.setups');
    Route::get('setups/{run}', ShowSetupController::class)->name('setups.show');
    Route::post('setups/{run}/choices/{choice}', ChooseSetupActionController::class)->name('setups.choose');
    Route::post('setups/{run}/command-line', IssueSetupCommandLineController::class)->name('setups.command-line');
    Route::post('setups/{run}/folder', ConfirmSetupFolderController::class)->name('setups.folder');
    Route::post('setups/{run}/machine-folder', ChooseSetupFolderController::class)->name('setups.machine-folder');
    Route::post('setups/{run}/repository', ChooseSetupRepositoryController::class)->name('setups.repository');
    Route::post('setups/{run}/open', OpenSetupController::class)->name('setups.open');
    Route::post('setups/{run}/dismiss', DismissSetupController::class)->name('setups.dismiss');
    Route::post('setups/{run}/restart', RestartSetupController::class)->name('setups.restart');
    Route::post('setups/{run}/finish', CompleteSetupController::class)->name('setups.finish');
});
