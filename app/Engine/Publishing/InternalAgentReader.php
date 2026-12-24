<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Publishing\Contracts\InternalAgentSource;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Reads which agents the journal uses for itself, from every part that brings some.
 */
final readonly class InternalAgentReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The ids of those agents' actors.
     *
     * @return list<string>
     */
    public function actorIds(): array
    {
        $actorIds = [];

        foreach ($this->queries() as $ids) {
            foreach ($ids->toBase()->pluck('actor_id') as $actorId) {
                $actorIds[] = Str::of($actorId)->toString();
            }
        }

        return $actorIds;
    }

    /**
     * Leaves those agents out of a query of agents, inside that one query.
     *
     * @param  Builder<covariant Model>  $agents
     */
    public function excludeFrom(Builder $agents): void
    {
        foreach ($this->queries() as $ids) {
            $agents->whereNotIn('actor_id', $ids);
        }
    }

    /**
     * The query of each part that brings some.
     *
     * @return list<Builder<covariant Model>>
     */
    private function queries(): array
    {
        return $this->journal->extensions()
            ->implementing(InternalAgentSource::class)
            ->gather(static fn (InternalAgentSource $source): array => [$source->internalActorIds()]);
    }
}
