<?php

declare(strict_types=1);

use Domain\Automation\Http\Controllers\AskForAutomationController;
use Domain\Automation\Http\Controllers\PreviewCheckController;
use Domain\Automation\Http\Controllers\ReadSentenceController;
use Domain\Automation\Http\Controllers\ShowAutomationChoicesController;
use Domain\Automation\Http\Controllers\ShowAutomationHistoryController;
use Domain\Automation\Http\Controllers\ShowNextTimesController;
use Domain\Automation\Http\Controllers\ShowTriggerPluralsController;
use Illuminate\Support\Facades\Route;

Route::get('/automations/{automation}/history', ShowAutomationHistoryController::class)->name('automations.history');
Route::post('/automation-choices', ShowAutomationChoicesController::class)->name('automation_choices.show');
Route::post('/automation-wishes', AskForAutomationController::class)->name('automation_wishes.store');
Route::post('/automation-times', ShowNextTimesController::class)->name('automation_times.show');
Route::post('/automation-trigger-plurals', ShowTriggerPluralsController::class)->name('automation_trigger_plurals.show');
Route::post('/automation-sentences', ReadSentenceController::class)->name('automation_sentences.show');
Route::post('/automation-checks/preview', PreviewCheckController::class)->name('automation_checks.preview');
