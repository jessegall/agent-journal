<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Listeners;

use App\Engine\Sessions\Models\Support\HookDatabaseUser;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Illuminate\Database\Events\MigrationsEnded;
use Illuminate\Database\Events\NoPendingMigrations;
use Illuminate\Database\QueryException;
use Psr\Log\LoggerInterface;

/**
 * Gives the program that answers the hooks its user of the database, after every update of the tables.
 */
final readonly class RenewHookDatabaseUser
{
    public function __construct(private HookDatabaseUser $user, private LoggerInterface $log) {}

    /**
     * Renews the user, also when no table had to change. Where there is none and the journal may make none, the app goes on
     * answering every hook.
     */
    public function handle(MigrationsEnded|NoPendingMigrations $event): void
    {
        if ($event->method !== 'up') {
            return;
        }

        try {
            $this->user->renew();
        } catch (QueryException $refused) {
            // The message of the exception itself holds the statement, and so the password.
            $this->log->warning('The program for hooks has no user of the database, so the app answers its hooks.', [
                'code' => $refused->getCode(),
                RecordSystemLogEntryData::COULD_NOT_WORK => true,
            ]);
        }
    }
}
