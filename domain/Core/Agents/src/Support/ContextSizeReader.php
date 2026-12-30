<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\Contracts;
use Domain\Core\Agents\Dto\ContextSize;
use Domain\Core\Agents\Models\Agent;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * After how many tokens the context of an agent is compacted: the size chosen for it, else that of the parents above it,
 * fitted to its own model.
 */
#[Scoped]
final readonly class ContextSizeReader implements Contracts\ContextSizeReader
{
    public function __construct(
        private AccountProviderRegistry $providers,
        private DriverRunStore $runs,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ofActor(string $actorId): ContextSize
    {
        $agent = Agent::query()->forActorId($actorId)->firstOrFail();

        return $this->of($agent);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function inheritedByActor(string $actorId): ContextSize
    {
        $agent = Agent::query()->forActorId($actorId)->firstOrFail();

        return $this->inheritedBy($agent);
    }

    /**
     * The size of the agent.
     */
    public function of(Agent $agent): ContextSize
    {
        if ($agent->compact_window > 0) {
            return $this->fittedTo($agent, $agent->compact_window);
        }

        return $this->inheritedBy($agent);
    }

    /**
     * The size the agent takes from the parents above it.
     */
    public function inheritedBy(Agent $agent): ContextSize
    {
        return $this->fittedTo($agent, $this->sizeGivenBy($agent->ancestors()));
    }

    /**
     * The asked size as the model of the agent takes it.
     */
    private function fittedTo(Agent $agent, int $asked): ContextSize
    {
        $models = $this->providers->ofDriver($agent->driver)->models();

        return new ContextSize($models->fittingCompactWindow($agent->model, $asked), $asked);
    }

    /**
     * The size chosen for the nearest parent that has one, else what the driver of the highest one reports.
     *
     * @param  list<Agent>  $parents  the nearest first
     * @return int
     */
    private function sizeGivenBy(array $parents): int
    {
        foreach ($parents as $parent) {
            if ($parent->compact_window > 0) {
                return $parent->compact_window;
            }
        }

        foreach (array_reverse($parents) as $parent) {
            $reported = $this->reportedBy($parent);

            if ($reported > 0) {
                return $reported;
            }
        }

        return 0;
    }

    /**
     * The size the driver of the agent says it works with; 0 when it says none.
     */
    private function reportedBy(Agent $agent): int
    {
        return $this->runs->findFirst(DriverRunFilters::byActors($agent->actor_id)->reportingContextWindow())
            ->flatMap(static fn (DriverRunContract $run): Option => $run->contextWindow)
            ->getOrElse(0);
    }
}
