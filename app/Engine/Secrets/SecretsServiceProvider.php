<?php

declare(strict_types=1);

namespace App\Engine\Secrets;

use App\Engine\Secrets\Console\CredentialServiceValidator;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Secrets\Http\CredentialServiceController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Override;

/**
 * Binds the secret store to the client of the credentials container, and in the container itself answers its
 * operations.
 */
final class SecretsServiceProvider extends ServiceProvider
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function register(): void
    {
        $this->app->bind(SecretStorage::class, CredentialServiceClient::class);
    }

    /**
     * Offers the command that proves the credentials service works, and, in the credentials container only, serves the
     * three operations with no session and no sign-in.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([CredentialServiceValidator::class]);
        }

        if (! config('journal.secrets.serves')) {
            return;
        }

        Route::post('credentials/seal', [CredentialServiceController::class, 'seal'])->name('credentials.seal');
        Route::post('credentials/open', [CredentialServiceController::class, 'open'])->name('credentials.open');
        Route::post('credentials/erase', [CredentialServiceController::class, 'erase'])->name('credentials.erase');
    }
}
