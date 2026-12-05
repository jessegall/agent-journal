<?php

declare(strict_types=1);

use Domain\Integrations\Enums\CredentialServiceOperation;
use Domain\Integrations\Http\Controllers\CredentialService\CredentialServiceController;
use Illuminate\Support\Facades\Route;

// Loaded only in the credential service, which serves nothing else and is reached only on its Unix socket.
Route::post('credentials/{operation}', CredentialServiceController::class)
    ->whereIn('operation', array_column(CredentialServiceOperation::cases(), 'value'))
    ->name('credentials.operation');
