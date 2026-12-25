<?php

declare(strict_types=1);

use Domain\Instructions\Http\Controllers\UploadUserInstructionsController;
use Illuminate\Support\Facades\Route;

Route::post('/instructions/uploads', UploadUserInstructionsController::class)->name('instructions.upload');

// The addresses instructions had while they were rules.
Route::permanentRedirect('/rules', '/instructions');
Route::permanentRedirect('/rules/{instruction}', '/instructions/{instruction}');
