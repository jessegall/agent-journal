<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Tests\Fixtures\OwnPasswordChecks\ClearShelfController;

// Laravel's own middleware goes to a page of its own and forgets the request.
Route::post('/shelf', ClearShelfController::class)->middleware(['auth', 'password.confirm']);
