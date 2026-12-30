<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Domains\ActorIds;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;

/**
 * Reads which agents run now with files the journal gave them.
 */
final readonly class RunningAgentReader
{
    public function __construct(private Contracts\PublishedFileReader $published, private DriverRunStore $runs) {}

    /**
     * The ids of the agents that have an open run and a version of their files in use.
     *
     * @return list<string>
     */
    public function actorIdsWithVersionInUse(): array
    {
        $actorIds = array_intersect(
            $this->published->actorIdsWithVersionInUse(),
            $this->runs->findMany(DriverRunFilters::all()->open(), new ActorIds()),
        );

        return array_values($actorIds);
    }
}
