<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Publishing\Contracts\SpentAgentSource;
use App\Engine\Publishing\Dto\BehindAgent;
use App\Engine\Publishing\Models\AgentPublication;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Reads which agents would get other files from a publish, from what is kept with their publications; it gathers no
 * files itself.
 */
#[ReadsWholeTable('the agents that can still work are told from all of them', ['agents'])]
final readonly class BehindAgentReader
{
    public function __construct(private InternalAgentReader $internalAgents, private Journal $journal) {}

    /**
     * The agents that can still work and are behind, or whose last delivery failed.
     *
     * @param  Option<list<string>>  $among  the only agents to look at; every agent without them
     * @param  bool  $withSnapshots
     * @return list<BehindAgent>
     */
    public function agents(bool $withSnapshots = false, Option $among = new None()): array
    {
        $internalIds = $this->internalAgents->actorIds();
        $behind = AgentPublication::query()->behind()->amongActors($among);

        foreach ($this->spentQueries() as $spent) {
            $behind->withoutActorsOf($spent);
        }

        $publications = $behind->inParts()->collect();

        return $publications->map(static fn (AgentPublication $publication): BehindAgent => BehindAgent::of(
            $publication,
            in_array($publication->actor_id, $internalIds, true),
            withSnapshot: $withSnapshots,
        ))->values()->all();
    }

    /**
     * The query of each part that knows agents that can work no more.
     *
     * @return list<Builder<covariant Model>>
     */
    private function spentQueries(): array
    {
        return $this->journal->extensions()
            ->implementing(SpentAgentSource::class)
            ->gather(static fn (SpentAgentSource $source): array => [$source->spentActorIds()]);
    }
}
