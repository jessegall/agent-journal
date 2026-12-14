<?php

declare(strict_types=1);

use Domain\Instructions\Http\Controllers\DownloadUserInstructionController;
use Domain\Instructions\Http\Controllers\UploadUserInstructionsController;
use Illuminate\Support\Facades\Route;

Route::post('/instructions/uploads', UploadUserInstructionsController::class)->name('instructions.upload');
Route::get('/instructions/{instruction}/download', DownloadUserInstructionController::class)->name('instructions.download');
