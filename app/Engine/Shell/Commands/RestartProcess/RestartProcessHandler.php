<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RestartProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Generator;

#[Handles(RestartProcessCommand::class)]
final readonly class RestartProcessHandler extends CommandHandler
{
    public function __construct(private ProcessQueue $queue) {}

    /**
     * Starts the process again, which takes no place in the line.
     *
     * @param  Process  $process
     * @return Generator<int, StartProcess>
     */
    public function handle(Process $process): Generator
    {
        yield from $this->queue->startNew($process);
    }
}
