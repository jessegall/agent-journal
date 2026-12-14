<?php

declare(strict_types=1);

use Domain\Profiles\Http\Controllers\CreateProfileController;
use Domain\Profiles\Http\Controllers\UpdateProfileController;
use Domain\Profiles\Http\Pages\ProfileScriptsPage;
use Domain\Profiles\Http\Pages\ProfileShowPage;
use Domain\Profiles\Http\Pages\ProfilesIndexPage;
use Illuminate\Support\Facades\Route;

Route::page('/profiles', ProfilesIndexPage::class)->name('profiles.index');
Route::page('/profiles/{profile}', ProfileShowPage::class)->name('profiles.show');
Route::page('/profiles/{profile}/scripts', ProfileScriptsPage::class)->name('profiles.scripts');
Route::post('/profiles', CreateProfileController::class)->name('profiles.store');
Route::post('/profiles/{profile}', UpdateProfileController::class)->name('profiles.update');
