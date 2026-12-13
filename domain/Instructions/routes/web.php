<?php

declare(strict_types=1);

use Domain\Instructions\Http\Controllers\DownloadUserInstructionController;
use Domain\Instructions\Http\Controllers\UploadUserInstructionsController;
use Domain\Instructions\Http\Pages\InstructionShowPage;
use Domain\Instructions\Http\Pages\InstructionsIndexPage;
use Illuminate\Support\Facades\Route;

Route::page('/instructions', InstructionsIndexPage::class)->name('instructions.index');
Route::page('/instructions/{instruction}', InstructionShowPage::class)->name('instructions.show');
Route::post('/instructions/uploads', UploadUserInstructionsController::class)->name('instructions.upload');
Route::get('/instructions/{instruction}/download', DownloadUserInstructionController::class)->name('instructions.download');
