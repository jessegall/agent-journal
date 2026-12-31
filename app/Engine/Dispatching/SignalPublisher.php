<?php

declare(strict_types=1);

namespace App\Engine\Dispatching;

use App\Engine\Dispatching\Enums\DispatcherFault;
use App\Engine\Dispatching\Enums\EngineMode;
use Carbon\CarbonImmutable;

/**
 * Publishes signals, and sets dispatchers aside, only while the engine has the right.
 */
final readonly class SignalPublisher
{
    /**
     * The seconds a receiver has to take an offer.
     */
    public const int OFFER_SECONDS = 10;

    /**
     * The longest a dispatcher stays set aside before its next try.
     */
    private const int BACKOFF_SECOND_LIMIT = 60;

    public function __construct(private EngineConnection $connection) {}

    /**
     * Publishes the signals in one statement and rings the receivers on commit.
     *
     * @param  EngineIdentity  $engine
     * @param  DispatchPage  $page
     * @param  int  $pass
     * @param  list<Signal>  $signals
     * @return int how many were published; none when another engine has the right by now
     */
    public function publish(EngineIdentity $engine, DispatchPage $page, int $pass, array $signals): int
    {
        if ($signals === []) {
            return 0;
        }

        $now = CarbonImmutable::now();
        $keys = array_map(static fn (Signal $signal): string => $signal->work->key, $signals);
        $revisions = array_map(static fn (Signal $signal): int => $signal->work->revision, $signals);
        $offers = array_map(static fn (Signal $signal): int => $signal->work->offer, $signals);

        $rows = $this->connection->database()->select(<<<'SQL'
            with owner as (
                update engine_owners set round = round + 1, progressed_at = ?
                 where installation = ? and instance = ? and generation = ? and round = ? and mode = ?
                returning installation, generation
            ), offered as (
                select * from unnest(?::text[], ?::bigint[], ?::bigint[])
                    with ordinality as s(key, revision, offer, position)
            ), sent as (
                update dispatcher_statuses as d
                   set outstanding = s.offer, last_offer = s.offer, offer_generation = o.generation,
                       expires_at = ?, given = d.given + 1, last_signal_at = ?, served_round = ?
                  from owner as o, offered as s
                 where d.installation = o.installation and d.key = s.key and d.revision = s.revision
                   and d.enabled and d.places > 0 and s.offer = d.last_offer + 1
                   and d.outstanding is null and d.served_round is distinct from ?
                returning d.key, d.outstanding, o.generation, d.revision, s.position
            )
            select pg_notify('journal_offer', concat_ws('/', generation, key, revision, outstanding))
              from (select * from sent order by position) as ordered
            SQL, [
                EngineOwnership::timeOf($now),
                $engine->installation,
                $engine->instance,
                $signals[0]->work->generation,
                $page->round,
                EngineMode::Running->value,
                SqlArray::of($keys),
                SqlArray::of($revisions),
                SqlArray::of($offers),
                EngineOwnership::timeOf($now->addSeconds(self::OFFER_SECONDS)),
                EngineOwnership::timeOf($now),
                $pass,
                $pass,
            ]);

        return count($rows);
    }

    /**
     * Holds the dispatcher back for 1, 2, 4 and up to 60 seconds, and drops its open offer.
     */
    public function setAside(EngineIdentity $engine, WaitingWork $work, DispatcherFault $fault): void
    {
        $now = CarbonImmutable::now();

        $this->connection->database()->update(<<<'SQL'
            update dispatcher_statuses as d
               set failures = d.failures + 1, last_failure = ?, outstanding = null, expires_at = null,
                   revision = d.revision + 1,
                   retry_at = ?::timestamptz + make_interval(secs => least(?, power(2, least(d.failures, 16))))
              from engine_owners as o
             where o.installation = ? and o.generation = ? and d.installation = o.installation and d.key = ?
               and d.revision = ?
            SQL, [
                $fault->value,
                EngineOwnership::timeOf($now),
                self::BACKOFF_SECOND_LIMIT,
                $engine->installation,
                $work->generation,
                $work->key,
                $work->revision,
            ]);
    }
}
