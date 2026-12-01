<?php

declare(strict_types=1);

use App\Http\Controllers\Profiles\DriverSwitchStageController;
use Illuminate\Support\Facades\Route;



Route::get('/profiles/switches/{requestId}', DriverSwitchStageController::class)
    ->middleware(['web', 'auth', 'journal.user'])
    ->whereUlid('requestId')
    ->name('profiles.switch-stage');
