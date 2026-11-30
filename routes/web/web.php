<?php

declare(strict_types=1);

use App\Http\Controllers\Web\LoginController;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'guest'])->group(function (): void {
    Route::get('/login', LoginController::class)->name('login');
});
