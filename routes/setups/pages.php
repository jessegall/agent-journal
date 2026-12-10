<?php

declare(strict_types=1);

use App\Deprecated\Http\Controllers\Setups\ChooseSetupActionController;
use App\Deprecated\Http\Controllers\Setups\ChooseSetupRepositoryController;
use App\Deprecated\Http\Controllers\Setups\CompleteSetupController;
use App\Deprecated\Http\Controllers\Setups\ConfirmSetupFolderController;
use App\Deprecated\Http\Controllers\Setups\DismissSetupController;
use App\Deprecated\Http\Controllers\Setups\IssueSetupCommandLineController;
use App\Deprecated\Http\Controllers\Setups\OpenSetupController;
use App\Deprecated\Http\Controllers\Setups\RestartSetupController;
use App\Deprecated\Http\Controllers\Setups\SetupsController;
use App\Deprecated\Http\Controllers\Setups\ShowSetupController;
use App\Deprecated\Records\Models\SettingsRecord;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user', 'can:edit,'.SettingsRecord::class])->group(function (): void {
    Route::get('settings/setups', SetupsController::class)->name('settings.setups');
    Route::get('setups/{run}', ShowSetupController::class)->name('setups.show');
    Route::post('setups/{run}/choices/{choice}', ChooseSetupActionController::class)->name('setups.choose');
    Route::post('setups/{run}/command-line', IssueSetupCommandLineController::class)->name('setups.command-line');
    Route::post('setups/{run}/folder', ConfirmSetupFolderController::class)->name('setups.folder');
    Route::post('setups/{run}/repository', ChooseSetupRepositoryController::class)->name('setups.repository');
    Route::post('setups/{run}/open', OpenSetupController::class)->name('setups.open');
    Route::post('setups/{run}/dismiss', DismissSetupController::class)->name('setups.dismiss');
    Route::post('setups/{run}/restart', RestartSetupController::class)->name('setups.restart');
    Route::post('setups/{run}/finish', CompleteSetupController::class)->name('setups.finish');
});
