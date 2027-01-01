<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Domains\PageMemory;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Reads the agents some actors are, once for all parts of a page that name them.
 */
#[Scoped]
final readonly class KnownAgents
{
    public function __construct(private AgentsApi $agents, private PageMemory $page) {}

    /**
     * The agents among the actors by their actor, the newest first; an actor that is no agent is left out.
     *
     * @param  list<string>  $actorIds
     * @return Collection<string, AgentContract>
     */
    public function among(array $actorIds): Collection
    {
        $found = $this->page->rememberEach(
            self::class,
            $actorIds,
            fn (array $unreadIds): array => $this->agents->findMany(AgentFilters::forActors($unreadIds))
                ->keyBy('actorId')
                ->all(),
        );

        return new Collection($found)->sortByDesc('number');
    }
}
