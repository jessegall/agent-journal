<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\StartedAgentSource;
use App\Engine\Domains\AnyOfSelected;
use App\Engine\Domains\Contracts\Journal;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\DatabaseManager;
use Illuminate\Database\Eloquent;
use Illuminate\Database\Query\Builder;

/**
 * Reads which agents work below an actor.
 */
#[Scoped]
final readonly class StartedAgentReader
{
    public function __construct(private Journal $journal, private DatabaseManager $database) {}

    /**
     * The actor ids of every agent below the actor, at any depth, for a caller that puts them in many queries.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function idsBelow(string $actorId): array
    {
        return $this->journal->extensions()
            ->implementing(StartedAgentSource::class)
            ->gather(static fn (StartedAgentSource $source): array => $source->actorIdsBelow($actorId));
    }

    /**
     * Keeps the rows whose column holds an agent below the actor, or one of the others, without reading who those are.
     *
     * @param  Eloquent\Builder<*>|Builder  $query
     * @param  string  $column
     * @param  string  $actorId
     * @param  string  ...$otherIds
     * @return void
     */
    public function keepBelow(
        Eloquent\Builder|Builder $query,
        string $column,
        string $actorId,
        string ...$otherIds,
    ): void {
        $finds = [...$this->findsBelow($actorId), ...array_map($this->findOf(...), array_values($otherIds))];
        $selected = array_shift($finds);

        if ($selected === null) {
            $query->whereRaw('false');

            return;
        }

        foreach ($finds as $find) {
            $selected->union($find);
        }

        // An array leaves the column its index, also inside a find with other conditions.
        $query->whereRaw(new AnyOfSelected($column, $selected), $selected->getBindings());
    }

    /**
     * The actor ids of every agent above the actor, up to the one no agent started.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    public function idsAbove(string $actorId): array
    {
        return $this->journal->extensions()
            ->implementing(StartedAgentSource::class)
            ->gather(static fn (StartedAgentSource $source): array => $source->actorIdsAbove($actorId));
    }

    /**
     * The queries for the agents below the actor, one of each source.
     *
     * @param  string  $actorId
     * @return list<Builder>
     */
    private function findsBelow(string $actorId): array
    {
        return $this->journal->extensions()
            ->implementing(StartedAgentSource::class)
            ->gather(static fn (StartedAgentSource $source): array => [$source->queryBelow($actorId)]);
    }

    /**
     * A query that gives the one actor id.
     */
    private function findOf(string $actorId): Builder
    {
        return $this->database->query()->selectRaw('cast(? as bpchar)', [$actorId]);
    }
}
