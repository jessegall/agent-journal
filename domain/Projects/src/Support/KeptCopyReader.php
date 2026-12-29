<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\Journal;
use Domain\Projects\Contracts\KeptCopySource;

/**
 * Names the agents that are gone and whose copy stays on a machine of the user who looks.
 */
final readonly class KeptCopyReader
{
    public function __construct(
        private Journal $journal,
        private CurrentActor $current,
        private ActorNameReader $names,
    ) {}

    /**
     * The names of those agents.
     *
     * @return list<string>
     */
    public function agentNames(): array
    {
        $userActorId = $this->current->actor()->actorId();
        $actorIds = [];

        foreach ($this->journal->extensions()->implementing(KeptCopySource::class)->make() as $source) {
            array_push($actorIds, ...$source->agentsWithKeptCopies($userActorId));
        }

        return array_values($this->names->namesOf($actorIds));
    }
}
