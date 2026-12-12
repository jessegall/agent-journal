<?php

declare(strict_types=1);

use Domain\Autofill\Http\Controllers\CreateDraftController;
use Illuminate\Support\Facades\Route;

Route::post('/drafts', CreateDraftController::class)->name('drafts.store');
