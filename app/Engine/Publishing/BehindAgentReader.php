<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Actors\Contracts\StartedAgentSource;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Publishing\Dto\BehindAgent;
use App\Engine\Publishing\Models\AgentPublication;

/**
 * Reads which agents would get other files from a publish, from what is kept with their publications; it gathers no
 * files itself.
 */
final readonly class BehindAgentReader
{
    public function __construct(private InternalAgentReader $internalAgents, private Journal $journal) {}

    /**
     * The agents that are behind, or whose last delivery failed.
     *
     * @param  Option<list<string>>  $among  the only agents to look at; every agent without them
     * @return list<BehindAgent>
     */
    public function agents(Option $among = new None()): array
    {
        $internalIds = $this->internalAgents->actorIds();
        $publications = AgentPublication::query()->behind()->amongActors($among)->inParts()->collect();
        $startedIds = $this->startedAmong($publications->pluck('actor_id')->map(strval(...))->values()->all());

        return $publications->map(static fn (AgentPublication $publication): BehindAgent => BehindAgent::of(
            $publication,
            in_array($publication->actor_id, $internalIds, true),
            in_array($publication->actor_id, $startedIds, true),
        ))->values()->all();
    }

    /**
     * Which of the actors are agents another agent started.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function startedAmong(array $actorIds): array
    {
        return $this->journal->extensions()
            ->implementing(StartedAgentSource::class)
            ->gather(static fn (StartedAgentSource $source): array => $source->startedAmong($actorIds));
    }
}
