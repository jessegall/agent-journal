<?php

declare(strict_types=1);

namespace Domain\Delegation\Support;

use App\Engine\Options\Option;
use Domain\Profiles\Contracts\AgentAccessReader;

/**
 * Whether an agent may start a child agent of the journal: its own profile and, for a native agent, those of the agents
 * above it in the same driver all have to allow it.
 */
final readonly class DispatchPermission
{
    public function __construct(private AgentAccessReader $access) {}

    /**
     * Why the agent may start none, in the words of the profile that refuses it; none when it may.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function refusalFor(string $actorId): Option
    {
        return $this->access->accessOf($actorId)->dispatchRefusal();
    }
}
