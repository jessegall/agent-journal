<?php

declare(strict_types=1);

use Domain\TestExtension\Http\Controllers\CreateNotesRoleController;
use Domain\TestExtension\Http\Controllers\DeleteNotesRoleController;
use Illuminate\Support\Facades\Route;

Route::post('/test-notes/roles', CreateNotesRoleController::class)->name('test-notes.roles.store');
Route::post('/test-notes/roles/{role}/delete', DeleteNotesRoleController::class)->name('test-notes.roles.destroy');
