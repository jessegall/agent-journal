<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Domains\ActorIds;
use App\Engine\States\Contracts\CurrentWalk;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Profiles\Contracts;
use Domain\Profiles\Dto\AgentAccess;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Finds the profiles an agent is held to: its own, and for a native agent also those of the agents above it in the same
 * driver. All states of one walk share what was read, and the next walk reads it again.
 */
#[Scoped]
final readonly class AgentAccessReader implements Contracts\AgentAccessReader
{
    public function __construct(
        private AgentsApi $agents,
        private AgentProfileReader $profiles,
        private CurrentWalk $walk,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function accessOf(string $actorId): AgentAccess
    {
        return $this->walk->remember("access:{$actorId}", fn (): AgentAccess => $this->readOf(
            $actorId,
            AgentFilters::nativeGiversOf($actorId),
        ));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lineAccessOf(string $actorId): AgentAccess
    {
        return $this->walk->remember(
            "line-access:{$actorId}",
            fn (): AgentAccess => $this->readOf($actorId, AgentFilters::above($actorId)),
        );
    }

    /**
     * What the profile of the agent and those of the agents above it allow as they stand now.
     */
    private function readOf(string $actorId, AgentFilters $above): AgentAccess
    {
        $giverIds = $this->agents->findMany($above, new ActorIds());
        $profile = $this->profiles->profileOf($actorId);
        $profiles = [...$profile];

        foreach ($giverIds as $giverId) {
            array_push($profiles, ...$this->profiles->profileOf($giverId));
        }

        return new AgentAccess($profiles, $profile->isDefined());
    }
}
