<?php

declare(strict_types=1);

namespace App\Sessions\Commands\ReleaseStopHold;

use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\Events\Sessions\StopHoldReleased;
use App\Exceptions\StartRefused;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use Generator;

final readonly class ReleaseStopHoldHandler implements CommandHandler
{
    /**
     * @return Generator<int, AfterCommit, null, void>
     *
     * @throws StartRefused when the agent runs no session
     */
    public function handle(ReleaseStopHoldCommand $command): Generator
    {
        $session = AgentSession::findLiveOf($command->agentId)
            ?? throw StartRefused::notRunning(Agent::resolveNamesOf([$command->agentId])[0]);

        yield new AfterCommit(new StopHoldReleased($command->agentId, $session->id, $command->holdId));
    }
}
