<?php

declare(strict_types=1);

use Domain\Automation\Http\Controllers\ShowNextTimesController;
use Illuminate\Support\Facades\Route;

Route::post('/automation-times', ShowNextTimesController::class)->name('automation_times.show');
