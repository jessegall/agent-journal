<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Domains\ActorIds;
use App\Engine\States\Contracts\CurrentWalk;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Profiles\Contracts;
use Domain\Profiles\Dto\AgentAccess;
use Override;
use Illuminate\Container\Attributes\Scoped;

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
        return $this->walk->remember("access:{$actorId}", fn (): AgentAccess => $this->read($actorId));
    }

    /**
     * What the profiles that hold the agent allow as they stand now.
     */
    private function read(string $actorId): AgentAccess
    {
        $giverIds = $this->agents->findMany(AgentFilters::nativeGiversOf($actorId), new ActorIds());
        $profile = $this->profiles->profileOf($actorId);
        $profiles = [...$profile];

        foreach ($giverIds as $giverId) {
            array_push($profiles, ...$this->profiles->profileOf($giverId));
        }

        return new AgentAccess($profiles, $profile->isDefined());
    }
}
