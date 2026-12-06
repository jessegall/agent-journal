<?php

declare(strict_types=1);

namespace App\Agents\Support;

use App\Agents\Models\Agent;
use App\Profiles\Data\ProfileAuthorization;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Contracts\ProfileRepository;
use App\Support\Resolver\Attributes\Resolver;

/**
 * The profile an agent's rights are weighed against: the pin of the session it runs now, or its profile as it would
 * start while it is idle.
 */
final readonly class AgentProfileProvider
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private ProfileRepository $profiles,

    ) {}

    public function profileAuthorizationOf(Agent $agent): ProfileAuthorization
    {
        $found = $this->session->liveFor($agent->id)->optional()->resolve();

        if ($found->isEmpty()) {
            $key = $agent->profile_key;

            return $this->profiles->snapshotFor($key)->authorization;
        }

        $session = $found->get();

        $key = $session->profile_key;

        return $this->profiles->admittedPin($key, $session->profile_revision)->authorization;
    }
}
