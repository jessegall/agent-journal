<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\FixProcessFiles;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Jobs\StartProcess;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\ProcessQueue;
use Generator;

#[Handles(FixProcessFilesCommand::class)]
final readonly class FixProcessFilesHandler extends CommandHandler
{
    public function __construct(private ProcessQueue $queue) {}

    /**
     * Keeps that the files are stored, and gives the process to its machine when that has room.
     *
     * @param  Process  $process
     * @return Generator<int, StartProcess, mixed, Process>
     */
    public function handle(Process $process): Generator
    {
        $process->fixFiles();

        yield from $this->queue->fill();

        return $process->refresh();
    }
}
