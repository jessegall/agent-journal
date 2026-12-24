<?php

declare(strict_types=1);

namespace Domain\Delegation\Support;

use App\Engine\Domains\ActorIds;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\ProfileFilters;

/**
 * Whether an agent may start a subagent of the journal: its own profile and, for a native subagent, those of the agents
 * above it in the same driver all have to allow it.
 */
final readonly class DispatchPermission
{
    public function __construct(private AgentsApi $agents, private ProfilesApi $profiles) {}

    /**
     * Why the agent may start none, in the words of the profile that refuses it; none when it may.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function refusalFor(string $actorId): Option
    {
        $giverIds = $this->agents->findMany(AgentFilters::nativeGiversOf($actorId), new ActorIds());

        foreach ($this->profiles->findMany(ProfileFilters::holdingAgents($actorId, $giverIds)) as $profile) {
            $refusal = $profile->journalDispatchRefusal();

            if ($refusal->isDefined()) {
                return $refusal;
            }
        }

        return new None();
    }
}
