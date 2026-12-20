<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Publishing\Contracts\InternalAgentSource;
use App\Engine\Publishing\Dto\BehindAgent;
use App\Engine\Publishing\Models\AgentPublication;

/**
 * Reads which agents would get other files from a publish, from what is kept with their publications; it gathers no
 * files itself.
 */
final readonly class BehindAgentReader
{
    public function __construct(
        private Journal $journal,
    ) {}

    /**
     * The agents that are behind, or whose last delivery failed.
     *
     * @param  Option<list<string>>  $among  the only agents to look at; every agent without them
     * @return list<BehindAgent>
     */
    public function agents(Option $among = new None()): array
    {
        $internalIds = $this->internalActorIds();
        $publications = AgentPublication::query()->behind()->amongActors($among)->get();

        return $publications->map(static function (AgentPublication $publication) use ($internalIds): BehindAgent {
            $isInternal = in_array($publication->actor_id, $internalIds, true);

            return BehindAgent::of($publication, $isInternal);
        })->values()->all();
    }

    /**
     * The ids of the agents the journal uses for itself.
     *
     * @return list<string>
     */
    private function internalActorIds(): array
    {
        $actorIds = [];

        foreach ($this->journal->extensions()->implementing(InternalAgentSource::class)->make() as $source) {
            array_push($actorIds, ...$source->internalActorIds());
        }

        return $actorIds;
    }
}
