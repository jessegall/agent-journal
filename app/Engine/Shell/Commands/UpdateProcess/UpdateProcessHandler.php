<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\UpdateProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Data\UpdateProcessData;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Generator;

#[Handles(UpdateProcessCommand::class)]
final readonly class UpdateProcessHandler extends CommandHandler
{
    public function __construct(private ProcessQueue $queue) {}

    /**
     * Gives the process its new type, and the place it had as another type to the next one in the line.
     *
     * @param  Process  $process
     * @param  UpdateProcessData  $data
     * @return Generator<int, StartProcess, mixed, Process>
     */
    public function handle(Process $process, UpdateProcessData $data): Generator
    {
        $process->updateWith($data);

        yield from $this->queue->fill();

        return $process->refresh();
    }
}
