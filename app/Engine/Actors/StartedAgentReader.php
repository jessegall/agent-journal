<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\StartedAgentSource;
use App\Engine\Domains\Contracts\Journal;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads which agents work below an actor.
 */
#[Scoped]
final readonly class StartedAgentReader
{
    public function __construct(private Journal $journal) {}

    /**
     * The actor ids of every agent below the actor, at any depth.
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
}
