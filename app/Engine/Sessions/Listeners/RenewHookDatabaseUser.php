<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Listeners;

use App\Engine\Sessions\Models\Support\HookDatabaseUser;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

/**
 * Gives the program that answers the hooks its user of the database, after every update of the tables.
 */
final readonly class RenewHookDatabaseUser
{
    public function __construct(private HookDatabaseUser $user) {}

    /**
     * Renews the user. Where the journal may make none, as in a cluster, the app goes on answering every hook.
     */
    public function handle(MigrationsEnded $event): void
    {
        if ($event->method !== 'up') {
            return;
        }

        try {
            $this->user->renew();
        } catch (QueryException $refused) {
            // The message of the exception itself holds the statement, and so the password.
            Log::warning('The program for hooks has no user of the database, so the app answers its hooks.', [
                'code' => $refused->getCode(),
            ]);
        }
    }
}
