<?php

declare(strict_types=1);

namespace App\Agents\Support;

use App\Agents\Models\Agent;
use App\Access\Data\SessionAuthorization;
use App\Sessions\Contracts\AgentProfileReader;
use PhpOption\Option;

/**
 * The profile an agent's rights are weighed against: the pin of the session it runs now, or its profile as it would
 * start while it is idle.
 */
final readonly class AgentProfileProvider
{
    public function __construct(

        private AgentProfileReader $profiles,

    ) {}

    public function profileAuthorizationOf(Agent $agent): SessionAuthorization
    {
        $found = Option::fromValue($agent->liveSession);

        if ($found->isEmpty()) {
            $key = $agent->profile_key;

            return $this->profiles->snapshotFor($key)->authorization;
        }

        $session = $found->get();

        $key = $session->profile_key;

        return $this->profiles->admittedPin($key, $session->profile_revision)->authorization;
    }
}
