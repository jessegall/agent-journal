<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Models\AgentSession;
use App\Docker\Dtos\Container;
use App\Drivers\AgentContainerService;
use App\Drivers\DriverService;
use App\Drivers\Dtos\AgentRun;
use App\Projects\Project\ProjectService;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionTokenService;
use App\Skills\SessionSkillService;

/**
 * Runs an agent's driver on one prompt, in a new container of its session's driver: the first run of a session
 * starts its conversation and issues its token; every later run continues the conversation with a fresh token, so
 * only the current run's hooks reach the journal.
 */
final readonly class AgentRunService
{
    public function __construct(
        private DriverService $drivers,
        private AgentContainerService $containers,
        private SessionTokenService $tokens,
        private SessionSkillService $skills,
        private ProjectService $projects,
    ) {}

    public function run(AgentSession $session, SessionTurn $turn): Container
    {
        $continues = $session->container_id !== null;
        $this->skills->hand($session);
        $token = $this->tokens->newTokenFor($session);

        $sessionResource = $session->asResource();
        $turnResource = $turn->asResource();

        $run = new AgentRun(
            $sessionResource->model,
            $sessionResource->effort,
            $turnResource->prompt,
            $sessionResource->accountId,
            $sessionResource->agentId,
            $continues,
            $sessionResource->id,
        );

        $driver = $this->drivers->get($session->driver_key);
        $project = $this->projects->mountsOf($session);

        return $this->containers->start(
            $driver,
            $run,
            $turn->id,
            $turn->container_name,
            $token,
            $project,
        );
    }
}
