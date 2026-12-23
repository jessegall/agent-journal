<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Commands\StopAgentProcesses;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Models\Process;
use Domain\Core\Agents\Models\Agent;
use Generator;

#[Handles(StopAgentProcessesCommand::class)]
final readonly class StopAgentProcessesHandler extends CommandHandler
{
    /**
     * Stops those that wait in the line first, so none of them starts when a running one ends, and then the running
     * ones. The agent gets one notice of all of them.
     *
     * @param  Agent  $agent
     * @param  Actor  $actor
     * @return Generator<int, StopProcessCommand, mixed, list<string>>
     */
    public function handle(Agent $agent, Actor $actor): Generator
    {
        $processes = $agent->pendingProcessesFor($actor);

        foreach ($processes as $process) {
            yield new StopProcessCommand($process->id, StopReason::AllRequested);
        }

        $agent->notifyProcessesStopped($actor, $processes);

        return $processes->map(static fn (Process $process): string => $process->id)->values()->all();
    }
}
