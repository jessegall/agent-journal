<?php

declare(strict_types=1);

namespace App\Engine\Dispatching;

use App\Engine\Settings\Contracts\InstallationId;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\DB;
use Illuminate\Database\PostgresConnection;

/**
 * Notes that work waits for a dispatcher and rings the engine. It writes on the journal's connection, so it is part of
 * the transaction that made the work, and rings only when that commits.
 */
final readonly class WaitingWorkWriter
{
    public function __construct(
        #[DB]
        private PostgresConnection $database,
        private InstallationId $installation,
    ) {}

    /**
     * Work that a person waits for.
     */
    public function arrivedFromPerson(string $key): void
    {
        $this->ring('person_revision = person_revision + 1', [], $key);
    }

    /**
     * Work no person waits for.
     */
    public function arrived(string $key): void
    {
        $this->ring('other_revision = other_revision + 1', [], $key);
    }

    /**
     * Work to be done at the time; an earlier time noted before stays.
     */
    public function dueAt(string $key, CarbonImmutable $time): void
    {
        $this->ring('due_at = least(due_at, ?::timestamptz)', [EngineOwnership::timeOf($time)], $key);
    }

    /**
     * @param  literal-string  $change
     * @param  list<string>  $values
     * @param  string  $key
     */
    private function ring(string $change, array $values, string $key): void
    {
        $this->database->select(
            "with changed as (update dispatcher_statuses set {$change} where installation = ? and key = ? returning key)
             select pg_notify('journal_ready', key) from changed",
            [...$values, $this->installation->value(), $key],
        );
    }
}
