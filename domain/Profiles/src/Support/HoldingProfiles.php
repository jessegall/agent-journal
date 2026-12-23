<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Profiles\Models\Profile;

/**
 * Finds the profiles an agent is held to: its own, and for a native subagent also those of the agents above it in the
 * same driver. It works with the rights of the agent that started it, never with more.
 */
final readonly class HoldingProfiles
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * The profiles that hold the agent, its own first; none for an agent nobody gave one.
     *
     * @param  string  $actorId
     * @return list<Profile>
     */
    public function holding(string $actorId): array
    {
        $profiles = [];

        foreach ([$actorId, ...$this->agents->nativeGiversOf($actorId)] as $heldActorId) {
            foreach (Profile::query()->forAgent($heldActorId)->option() as $profile) {
                $profiles[] = $profile;
            }
        }

        return $profiles;
    }
}
