<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Presence\Commands\MarkActorOffline\MarkActorOfflineCommand;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Models\Process;
use Domain\Core\Agents\Models\Agent;

/**
 * Gives what ends all work of an agent that goes: its processes, its open runs and its presence, so its container stops.
 */
final readonly class AgentWorkEnder
{
    /**
     * The commands that end the work, with those that wait in the line first.
     *
     * @param  Agent  $agent
     * @param  StopReason  $reason
     * @return list<StopProcessCommand|EndDriverRunCommand|MarkActorOfflineCommand>
     */
    public function commandsFor(Agent $agent, StopReason $reason): array
    {
        $processes = Process::query()->onMachineOf($agent->actor_id)->pendingInBackground()->oldest('status')->get();
        $commands = [];

        foreach ($processes as $process) {
            $commands[] = new StopProcessCommand($process->id, $reason);
        }

        foreach ($agent->openRunIds() as $runId) {
            $commands[] = new EndDriverRunCommand($runId);
        }

        $commands[] = new MarkActorOfflineCommand($agent->actor_id);

        return $commands;
    }
}
