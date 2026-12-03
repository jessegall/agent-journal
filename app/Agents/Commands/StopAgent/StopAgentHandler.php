<?php

declare(strict_types=1);

namespace App\Agents\Commands\StopAgent;

use App\Agents\AgentStopService;
use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;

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
