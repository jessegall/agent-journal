<?php

declare(strict_types=1);

use App\Deprecated\Http\Controllers\Assignments\AssignRecordController;
use App\Deprecated\Http\Controllers\Assignments\ReassignRecordController;
use App\Deprecated\Http\Controllers\Assignments\ShowAssignmentController;
use App\Deprecated\Http\Controllers\Assignments\UnassignRecordController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth', 'journal.user'])
    ->prefix('assignments')
    ->name('assignments.')
    ->group(function (): void {
        Route::get('show', ShowAssignmentController::class)->name('show');
        Route::post('assign', AssignRecordController::class)->name('assign');
        Route::post('reassign', ReassignRecordController::class)->name('reassign');
        Route::post('unassign', UnassignRecordController::class)->name('unassign');
    });
