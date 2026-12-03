<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Models\AgentSession;
use App\Docker\Contracts\DockerService as Docker;
use App\Projects\Project\ProjectService;
use App\Sessions\AgentSessions;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionTokenService;
use Carbon\CarbonImmutable;

/**
 * Ends an agent's session: the run of it that still goes stops, the session ends and its token no longer admits calls.
 */
final readonly class AgentStopService
{
    public function __construct(
        private Docker $docker,
        private AgentSessions $sessions,
        private SessionTokenService $tokens,
        private ProjectService $projects,
    ) {}

    /**
     * Records the session's departure first, so no new turn is admitted, then stops its container and settles its live
     * turn before the session ends.
     */
    public function stop(AgentSession $session): void
    {
        $session->requestDeparture(CarbonImmutable::now());

        if ($session->container_id !== null) {
            $this->docker->stopContainer($session->container_id);
        }

        $this->settleLiveTurnOf($session);

        // The container is confirmed gone, so the session no longer holds its project; the stack still runs to take it.
        $this->projects->release($session);
        $this->sessions->end($session);
        $this->projects->applyAfterDeparture($session);

        // A session that never ran was never given a token, so it has none to revoke.
        if ($session->loadMissing('sessionToken')->sessionToken !== null) {
            $this->tokens->revoke($session);
        }
    }

    private function settleLiveTurnOf(AgentSession $session): void
    {
        $turn = SessionTurn::findLiveOf($session->id);

        if ($turn !== null) {
            $turn->exit();
        }
    }
}
