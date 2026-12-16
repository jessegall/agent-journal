<?php

declare(strict_types=1);

use Domain\Instructions\Http\Controllers\UploadUserInstructionsController;
use Illuminate\Support\Facades\Route;

Route::post('/instructions/uploads', UploadUserInstructionsController::class)->name('instructions.upload');
