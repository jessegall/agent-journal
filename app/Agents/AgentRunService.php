<?php

declare(strict_types=1);

namespace App\Agents;

use App\Docker\Values\Container;
use App\Drivers\AgentContainerService;
use App\Drivers\DriverService;
use App\Drivers\Values\AgentRun;
use App\Models\Agents\AgentSession;
use App\Sessions\SessionTokens;
use App\Skills\SessionSkillService;
use Illuminate\Support\Str;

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
    ) {}

    public function run(AgentSession $session, string $prompt): Container
    {
        $continues = $session->container_id !== null;
        $this->skills->hand($session);
        $token = $this->tokens->newTokenFor($session);

        $run = new AgentRun(
            $session->model,
            $session->effort,
            $prompt,
            $session->account_id,
            $session->agent_id,
            $continues,
            $session->id,
        );

        $name = "journal-agent-{$session->id}-".Str::lower((string) Str::ulid());
        $container = $this->containers->start($this->drivers->get($session->driver_key), $run, $name, $token);

        $session->runIn($container->id);

        return $container;
    }
}
