<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RecordFailedStop;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Generator;

#[Handles(RecordFailedStopCommand::class)]
final readonly class RecordFailedStopHandler extends CommandHandler
{
    public function __construct(private ProcessQueue $queue) {}

    /**
     * Records the failed stop of the process, and gives its place in the line to the next one.
     *
     * @param  Process  $process
     * @return Generator<int, StartProcess>
     */
    public function handle(Process $process): Generator
    {
        $process->failStop();

        yield from $this->queue->fill();
    }
}
