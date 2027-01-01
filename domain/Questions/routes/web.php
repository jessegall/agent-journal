<?php

declare(strict_types=1);

use Domain\Questions\Http\Controllers\ShowShownFileController;
use Illuminate\Support\Facades\Route;

Route::get('/questions/{question}/shown/{version}/{position}', ShowShownFileController::class)
    ->middleware('auth')
    ->whereNumber(['version', 'position'])
    ->name('questions.shown');
