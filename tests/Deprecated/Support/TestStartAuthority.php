<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support;

use App\Deprecated\Access\Dtos\StartProfileAuthority;
use App\Agents\Models\Agent;
use App\Deprecated\Sessions\Contracts\AgentProfileReader;
use Illuminate\Container\Container;

/**
 * The authority an agent acts under in a test that sets it by hand: the pinned revision of its profile, as a real
 * start would carry, or none for an agent without one.
 */
final class TestStartAuthority
{
    /**
     * The authority of the agent's own profile when the agent has an active one; no profile otherwise.
     */
    public static function forAgent(string $agentId): StartProfileAuthority
    {
        $key = Agent::query()->whereKey($agentId)->first()?->profile_key;

        if ($key === null) {
            return new StartProfileAuthority();
        }

        $profiles = Container::getInstance()->make(AgentProfileReader::class);

        if (! $profiles->has($key)) {
            return new StartProfileAuthority();
        }

        return new StartProfileAuthority($profiles->snapshotFor($key));
    }
}
