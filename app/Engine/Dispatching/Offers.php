<?php

declare(strict_types=1);

namespace App\Engine\Dispatching;

use App\Engine\Settings\Contracts\InstallationId;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\DB;
use Illuminate\Database\PostgresConnection;

/**
 * What a receiver reports to the engine: how much it can take, and which offer it took.
 */
final readonly class Offers
{
    public function __construct(
        #[DB]
        private PostgresConnection $database,
        private InstallationId $installation,
    ) {}

    /**
     * Sets how many the receiver of the dispatcher can take, and rings the engine.
     */
    public function announce(string $key, int $places): void
    {
        $this->database->select(<<<'SQL'
            with changed as (
                update dispatcher_statuses set places = ?, revision = revision + 1
                 where installation = ? and key = ? and places <> ?
                returning key
            )
            select pg_notify('journal_ready', key) from changed
            SQL, [$places, $this->installation->value(), $key, $places]);
    }

    /**
     * Takes the offer of the signal; not when it is stale, taken or revoked. Only one of two takers gets it.
     */
    public function take(Signal $signal): bool
    {
        $work = $signal->work;

        $taken = $this->database->update(<<<'SQL'
            update dispatcher_statuses as d
               set outstanding = null, expires_at = null, taken = d.taken + 1, last_taken_at = ?,
                   failures = 0, retry_at = null, last_failure = null, revision = d.revision + 1
              from engine_owners as o
             where o.installation = d.installation and o.generation = ? and d.installation = ? and d.key = ?
               and d.offer_generation = o.generation and d.revision = ? and d.outstanding = ?
            SQL, [
                EngineOwnership::timeOf(CarbonImmutable::now()),
                $work->generation,
                $this->installation->value(),
                $work->key,
                $work->revision,
                $work->offer,
            ]);

        return $taken === 1;
    }
}
