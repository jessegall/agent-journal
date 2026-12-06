<?php

declare(strict_types=1);

namespace App\Sessions\Commands\ReleaseStopHold;

use App\Agents\Exceptions\StartRefused;
use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Events\StopHoldReleased;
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
        $session = AgentSessionResolver::liveOf($command->agentId)->optional()->resolve()->getOrElse(null)
            ?? throw StartRefused::notRunning(Agent::resolveNamesOf([$command->agentId])[0]);

        yield new StopHoldReleased($command->agentId, $session->id, $command->holdId)->afterCommit();
    }
}
