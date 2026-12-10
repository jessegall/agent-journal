<?php

declare(strict_types=1);

use Domain\Profiles\Http\Pages\ProfileShowPage;
use Domain\Profiles\Http\Pages\ProfilesIndexPage;
use Illuminate\Support\Facades\Route;

Route::get('/profiles', ProfilesIndexPage::class)->name('profiles.index');
Route::get('/profiles/{profile}', ProfileShowPage::class)->name('profiles.show');
