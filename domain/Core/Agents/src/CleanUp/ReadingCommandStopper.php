<?php

declare(strict_types=1);

namespace Domain\Core\Agents\CleanUp;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Contracts\ShellLineReader;
use App\Engine\Shell\Enums\StopReason;
use App\Engine\Shell\Resources\ProcessResource;
use Carbon\CarbonInterface;

/**
 * Stops the commands that only read and that a finished child agent left running; one that changes files goes on.
 */
final readonly class ReadingCommandStopper
{
    public function __construct(
        private ProcessReader $processes,
        private DoneAgentReader $children,
        private ShellLineReader $lines,
        private CommandBus $commands,
    ) {}

    /**
     * Stops those of the child agents that are quiet since the time.
     */
    public function stopQuietSince(CarbonInterface $quietSince): void
    {
        $pending = $this->processes->pendingOfAgents();

        if ($pending === []) {
            return;
        }

        $actorIds = array_values(array_unique(array_column($pending, 'actorId')));
        $resting = $this->children->restingAmong($actorIds, $quietSince);

        $left = array_filter(
            $pending,
            fn (ProcessResource $process): bool => in_array($process->actorId, $resting, true)
                && $this->lines->read($process->command)->isReadOnly,
        );

        foreach ($left as $process) {
            rescue(fn () => $this->commands->dispatch(new StopProcessCommand($process->id, StopReason::CleanedUp)));
        }
    }
}
