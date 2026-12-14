<?php

declare(strict_types=1);

use Domain\Profiles\Http\Controllers\CreateProfileController;
use Domain\Profiles\Http\Controllers\UpdateProfileController;
use Illuminate\Support\Facades\Route;

Route::post('/profiles', CreateProfileController::class)->name('profiles.store');
Route::post('/profiles/{profile}', UpdateProfileController::class)->name('profiles.update');
