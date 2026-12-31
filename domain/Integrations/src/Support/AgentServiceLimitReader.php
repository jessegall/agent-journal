<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Integrations\Dto\ServiceLimit;
use Domain\Integrations\Models\AgentServiceLimit;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads what the lists leave an agent: its own and those of the agents above it, also of those deleted since, as they
 * are now.
 */
#[Scoped]
final class AgentServiceLimitReader
{
    /**
     * @var array<string, ServiceLimit>  by the actor, for this request alone
     */
    private array $read = [];

    public function __construct(private readonly AgentsApi $agents) {}

    /**
     * What the agent may use, read once for each request.
     */
    public function limitOf(string $actorId): ServiceLimit
    {
        return $this->read[$actorId] ??= $this->readLimitOf($actorId);
    }

    /**
     * Has each limit read again, after a list or a parent was written.
     */
    public function forget(): void
    {
        $this->read = [];
    }

    /**
     * What the lists leave the agent as they are now.
     */
    private function readLimitOf(string $actorId): ServiceLimit
    {
        $limit = new ServiceLimit();

        if (! AgentServiceLimit::query()->limited()->exists()) {
            return $limit;
        }

        $seen = [];
        $waiting = [$actorId];

        while ($waiting !== []) {
            $ids = $this->withAgentsAbove($waiting);
            $rows = AgentServiceLimit::query()->forActors($ids)->get();
            $seen = [...$seen, ...$ids];
            $parents = [];

            foreach ($rows as $row) {
                foreach ($row->list() as $list) {
                    $limit = $limit->narrowedBy($list);
                }

                $parents = [...$parents, ...$row->parent_actor_id];
            }

            $waiting = array_values(array_diff(array_unique($parents), $seen));
        }

        return $limit;
    }

    /**
     * The actors, with every agent above each.
     *
     * @param  list<string>  $actorIds
     * @return list<string>
     */
    private function withAgentsAbove(array $actorIds): array
    {
        $above = $this->agents->findMany(AgentFilters::withAncestors($actorIds));
        $aboveIds = $above->map(static fn (AgentContract $agent): string => $agent->actorId)->values()->all();

        return array_values(array_unique([...$actorIds, ...$aboveIds]));
    }
}
