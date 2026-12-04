<?php

declare(strict_types=1);

namespace App\Agents\Support;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Profiles\Data\ProfileAuthorization;
use App\Profiles\Data\ProfileKey;
use App\Sessions\Contracts\ProfileRepository;

/**
 * The profile an agent's rights are weighed against: the pin of the session it runs now, or its profile as it would
 * start while it is idle.
 */
final readonly class AgentProfiles
{
    public function __construct(private ProfileRepository $profiles) {}

    public function profileAuthorizationOf(Agent $agent): ProfileAuthorization
    {
        $session = AgentSession::findLiveOf($agent->id);

        if ($session === null) {
            $key = ProfileKey::fromString($agent->profile_key);

            return $this->profiles->snapshotFor($key)->authorization;
        }

        $key = ProfileKey::fromString($session->profile_key);

        return $this->profiles->admittedPin($key, $session->profile_revision)->authorization;
    }
}
