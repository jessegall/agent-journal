<?php

declare(strict_types=1);

use App\Http\Controllers\Connections\Integrations\GitReadController;
use Illuminate\Support\Facades\Route;

// A private transfer's bridge reads its leased repository through the journal, on a call its host signs.
Route::match(['GET', 'POST'], '/host/transfers/git/{operation}', GitReadController::class)
    ->middleware(['journal.host', 'throttle:600,1'])
    ->where('operation', 'info/refs|git-upload-pack')
    ->name('connections.transfers.git');
