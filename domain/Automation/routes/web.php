<?php

declare(strict_types=1);

use Domain\Automation\Http\Controllers\ShowAutomationHistoryController;
use Domain\Automation\Http\Controllers\ShowNextTimesController;
use Illuminate\Support\Facades\Route;

Route::get('/automations/{automation}/history', ShowAutomationHistoryController::class)->name('automations.history');
Route::post('/automation-times', ShowNextTimesController::class)->name('automation_times.show');
