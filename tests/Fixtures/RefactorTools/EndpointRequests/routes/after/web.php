<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Tests\Fixtures\RefactorTools\EndpointRequests\StoreShelfController;

Route::prefix('/shelves')->group(function (): void {
    Route::post('/', StoreShelfController::class)->name('shelves.store');
});
