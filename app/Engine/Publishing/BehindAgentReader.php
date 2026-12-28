<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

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
    public function __construct(private InternalAgentReader $internalAgents) {}

    /**
     * The agents that are behind, or whose last delivery failed.
     *
     * @param  Option<list<string>>  $among  the only agents to look at; every agent without them
     * @param  bool  $withSnapshots
     * @return list<BehindAgent>
     */
    public function agents(bool $withSnapshots = false, Option $among = new None()): array
    {
        $internalIds = $this->internalAgents->actorIds();
        $publications = AgentPublication::query()->behind()->amongActors($among)->inParts()->collect();

        return $publications->map(static fn (AgentPublication $publication): BehindAgent => BehindAgent::of(
            $publication,
            in_array($publication->actor_id, $internalIds, true),
            withSnapshot: $withSnapshots,
        ))->values()->all();
    }
}
