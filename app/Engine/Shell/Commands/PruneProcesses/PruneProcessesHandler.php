<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\PruneProcesses;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Events\ProcessesPruned;
use App\Engine\Shell\Models\Process;
use Generator;

#[Handles(PruneProcessesCommand::class)]
final readonly class PruneProcessesHandler extends CommandHandler
{
    /**
     * Deletes the processes and names those that went; a process that did not end is kept.
     *
     * @param  PruneProcessesCommand  $command
     * @return Generator<int, ProcessesPruned>
     */
    public function handle(PruneProcessesCommand $command): Generator
    {
        $prunedIds = Process::prune($command->processIds);

        if ($prunedIds !== []) {
            yield new ProcessesPruned($prunedIds);
        }
    }
}
