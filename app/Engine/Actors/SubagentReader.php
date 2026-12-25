<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\SubagentSource;
use App\Engine\Domains\Contracts\Journal;

/**
 * Reads which agents work below an actor.
 */
final readonly class SubagentReader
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
            ->implementing(SubagentSource::class)
            ->gather(static fn (SubagentSource $source): array => $source->actorIdsBelow($actorId));
    }
}
