<?php

declare(strict_types=1);

namespace App\Engine\Dispatching;

use App\Engine\Dispatching\Enums\EngineMode;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use stdClass;

/**
 * Reads in one statement whether the engine still has the right to publish, and what waits for its dispatchers.
 */
final readonly class WaitingWorkReader
{
    /**
     * The seconds between two writes of the engine's progress.
     */
    private const int PROGRESS_SECONDS = 5;

    public function __construct(private EngineConnection $connection) {}

    /**
     * The waiting work, people first; none once another engine has the right.
     *
     * @param  Dispatchers  $dispatchers
     * @param  EngineIdentity  $engine
     * @param  int  $generation
     * @param  Round  $round
     * @return Option<DispatchPage>
     */
    public function read(Dispatchers $dispatchers, EngineIdentity $engine, int $generation, Round $round): Option
    {
        $installation = $engine->installation;
        $instance = $engine->instance;
        $now = CarbonImmutable::now();
        $time = EngineOwnership::timeOf($now);

        $rows = $this->connection->database()->select(<<<'SQL'
            with beat as (
                update engine_owners set progressed_at = ?
                 where installation = ? and instance = ? and generation = ? and progressed_at < ?
            )
            select o.round, d.*
              from engine_owners as o
              left join lateral (
                  select s.key, s.revision, s.last_offer, s.places, s.outstanding,
                         s.person_revision > s.settled_person_revision as is_for_person
                    from dispatcher_statuses as s
                   where s.installation = o.installation and s.enabled and s.key = any (?::text[])
                     and (
                         (s.outstanding is not null and s.expires_at <= ?)
                         or (s.outstanding is null and s.places > 0 and s.served_round is distinct from ?
                             and (s.retry_at is null or s.retry_at <= ?)
                             and (s.person_revision > s.settled_person_revision
                                  or s.other_revision > s.settled_other_revision or s.due_at <= ?))
                     )
                   order by is_for_person desc, (s.key > ?) desc, s.key
                   limit ?
              ) as d on true
             where o.installation = ? and o.instance = ? and o.generation = ? and o.mode = ?
            SQL, [
                $time,
                $installation,
                $instance,
                $generation,
                EngineOwnership::timeOf($now->subSeconds(self::PROGRESS_SECONDS)),
                SqlArray::of($dispatchers->keys()),
                $time,
                $round->served(),
                $time,
                $time,
                $round->after,
                DispatchPage::LIMIT,
                $installation,
                $instance,
                $generation,
                EngineMode::Running->value,
            ]);

        if ($rows === []) {
            return new None();
        }

        return new Some($this->pageOf($generation, array_values($rows)));
    }

    /**
     * @param  int  $generation
     * @param  non-empty-list<stdClass>  $rows
     * @return DispatchPage
     */
    private function pageOf(int $generation, array $rows): DispatchPage
    {
        $ready = [];
        $expired = [];

        foreach ($rows as $row) {
            foreach (Option::fromValue($row->key) as $key) {
                $work = $this->workOf($generation, $key, $row);

                if ($work->hasOutstandingOffer) {
                    $expired[] = $work;
                } else {
                    $ready[] = $work;
                }
            }
        }

        return new DispatchPage((int) $rows[0]->round, $ready, $expired);
    }

    /**
     * The waiting work of one row.
     */
    private function workOf(int $generation, string $key, stdClass $row): WaitingWork
    {
        $outstanding = Option::fromValue($row->outstanding);
        $offer = $outstanding->getOrElse($row->last_offer + 1);

        return new WaitingWork(
            key: $key,
            generation: $generation,
            revision: (int) $row->revision,
            offer: (int) $offer,
            isEnabled: true,
            isDue: true,
            isForPerson: (bool) $row->is_for_person,
            hasOutstandingOffer: $outstanding->isDefined(),
            places: (int) $row->places,
        );
    }
}
