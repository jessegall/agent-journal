<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopAgent;

use App\Agents\AgentStopService;
use App\Bus\Contracts\CommandHandler;
use App\Exceptions\StartRefused;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;

final readonly class StopAgentHandler implements CommandHandler
{
    public function __construct(private AgentStopService $stops) {}

    /**
     * @throws StartRefused
     */
    public function handle(StopAgentCommand $command): void
    {
        $agent = Agent::query()->findOrFail($command->agentId);
        $session = AgentSession::findLiveOf($agent->id) ?? throw StartRefused::notRunning($agent->name);
        $this->stops->stop($session);
    }
}
