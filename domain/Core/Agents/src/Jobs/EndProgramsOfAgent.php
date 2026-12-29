<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Jobs;

use App\Engine\Bus\CommandBus;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Sessions\Commands\EndDriverRun\EndDriverRunCommand;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Ends the runs an agent had open when it was put away, which ends its programs. A run it started since goes on.
 */
final readonly class EndProgramsOfAgent implements BusMessage, ShouldQueue
{
    /**
     * @param  list<string>  $runIds
     */
    public function __construct(public array $runIds) {}

    /**
     * Ends each of the runs.
     */
    public function handle(CommandBus $commands): void
    {
        foreach ($this->runIds as $runId) {
            $commands->dispatch(new EndDriverRunCommand($runId));
        }
    }
}
