<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Domain\Core\Agents\Contracts;
use Domain\Core\Agents\Models\Agent;
use Override;

/**
 * After how many tokens the context of an agent is compacted: the size its user chose for it, else that of its parent,
 * so a child agent follows the agent that started it.
 */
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
    public function sizeOfActor(string $actorId): int
    {
        return $this->sizeOf(Agent::query()->forActorId($actorId)->firstOrFail());
    }

    /**
     * The size of the agent; 0 when nobody chose one, which leaves it to the driver.
     */
    public function sizeOf(Agent $agent): int
    {
        if ($agent->compact_window > 0) {
            return $this->providerOf($agent)->models()->fittingCompactWindow($agent->model, $agent->compact_window);
        }

        return $this->parentOnSameProvider($agent)
            ->map($this->sizeForChildrenOf(...))
            ->map(fn (int $size): int => $this->providerOf($agent)->models()->fittingCompactWindow($agent->model, $size))
            ->getOrElse(0);
    }

    /**
     * The size the child agents of the parent take: its own, or the one its driver works with when its user chose that
     * in the driver itself, as in a terminal.
     */
    private function sizeForChildrenOf(Agent $parent): int
    {
        $size = $this->sizeOf($parent);

        if ($size > 0 || ! $this->providerOf($parent)->models()->needsCompactWindow()) {
            return $size;
        }

        return $this->runs->findFirst(DriverRunFilters::byActors($parent->actor_id)->reportingContextWindow())
            ->flatMap(static fn (DriverRunContract $run): Option => $run->contextWindow)
            ->getOrElse(0);
    }

    /**
     * The parent, when both work with the same provider: the models of another one hold another number of tokens.
     *
     * @param  Agent  $agent
     * @return Option<Agent>
     */
    private function parentOnSameProvider(Agent $agent): Option
    {
        $provider = $this->providerOf($agent);

        return $agent->findParent()->filter(fn (Agent $parent): bool => $this->providerOf($parent)->equals($provider));
    }

    /**
     * The provider of the driver the agent works with.
     */
    private function providerOf(Agent $agent): AccountProvider
    {
        return $this->providers->ofDriver($agent->driver);
    }
}
