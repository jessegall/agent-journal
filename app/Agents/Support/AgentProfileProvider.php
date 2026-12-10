<?php

declare(strict_types=1);

namespace App\Agents\Support;

use App\Access\Data\SessionAuthorization;
use App\Agents\Resources\AgentResource;
use App\Sessions\Contracts\AgentProfileReader;

/**
 * The profile an agent's rights are weighed against: the pin of the session it runs now, or its profile as it would
 * start while it is idle.
 *
 * @deprecated
 */
final readonly class AgentProfileProvider
{
    public function __construct(

        private AgentProfileReader $profiles,

    ) {}

    public function profileAuthorizationOf(AgentResource $agent): SessionAuthorization
    {
        if ($agent->liveSession->doesNotExist()) {
            return $this->currentAuthorizationOf($agent);
        }

        $session = $agent->liveSession->resolve();

        if ($session->profileKey === null || $session->startRevision === null) {
            return new SessionAuthorization();
        }

        return $this->profiles->admittedPin($session->profileKey, $session->startRevision)->authorization;
    }

    /**
     * The authorization of the agent's profile as it stands now; an agent without a profile is limited by none.
     */
    private function currentAuthorizationOf(AgentResource $agent): SessionAuthorization
    {
        if ($agent->profileKey === null) {
            return new SessionAuthorization();
        }

        return $this->profiles->snapshotFor($agent->profileKey)->authorization;
    }
}
