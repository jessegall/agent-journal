<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Models\AgentSession;
use App\Drivers\AgentContainerService;
use App\Drivers\Data\AgentRun;
use App\Drivers\DriverService;
use App\Projects\ProjectService;
use App\Sessions\Models\SessionTurn;
use App\Sessions\SessionTokens;
use App\Skills\SessionSkillService;
use App\Support\Docker\Data\Container;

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
        private SessionTokens $tokens,
        private SessionSkillService $skills,
        private ProjectService $projects,
    ) {}

    public function run(AgentSession $session, SessionTurn $turn): Container
    {
        $continues = $session->container_id !== null;
        $this->skills->hand($session);
        $token = $this->tokens->newTokenFor($session);

        $run = new AgentRun(
            $session->model,
            $session->effort,
            $turn->prompt,
            $session->account_id,
            $session->agent_id,
            $continues,
            $session->id,
        );

        return $this->containers->start(
            $this->drivers->get($session->driver_key),
            $run,
            $turn->id,
            $turn->container_name,
            $token,
            $this->projects->mountsOf($session),
        );
    }
}
