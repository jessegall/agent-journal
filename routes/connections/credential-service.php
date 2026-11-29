<?php

declare(strict_types=1);

use App\Http\Controllers\Connections\Integrations\GitReadController;
use Illuminate\Support\Facades\Route;

// A private import's clone reads its leased repository here, as a smart-HTTP remote, with its lease token.
Route::match(['GET', 'POST'], '/transfers/{lease}/repository.git/{operation}', GitReadController::class)
    ->middleware('throttle:600,1')
    ->whereUlid('lease')
    ->where('operation', 'info/refs|git-upload-pack')
    ->name('connections.transfers.git');
