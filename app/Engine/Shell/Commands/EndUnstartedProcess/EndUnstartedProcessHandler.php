<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\EndUnstartedProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Generator;

#[Handles(EndUnstartedProcessCommand::class)]
final readonly class EndUnstartedProcessHandler extends CommandHandler
{
    public function __construct(private ProcessQueue $queue) {}

    /**
     * Ends the process with why, and gives its place to the next one.
     *
     * @param  EndUnstartedProcessCommand  $command
     * @param  Process  $process
     * @return Generator<int, StartProcess, mixed, Process>
     */
    public function handle(EndUnstartedProcessCommand $command, Process $process): Generator
    {
        $process->endUnstarted($command->reason);

        yield from $this->queue->fill();

        return $process->refresh();
    }
}
