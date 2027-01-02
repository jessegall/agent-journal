<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\AddRunSubjects;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Models\Process;

#[Handles(AddRunSubjectsCommand::class)]
final readonly class AddRunSubjectsHandler extends CommandHandler
{
    /**
     * Adds the subjects to those of the turn, and to those of each process the turn started that still runs.
     */
    public function handle(AddRunSubjectsCommand $command, DriverRun $run): void
    {
        $run->addSubjects($command->subjects);

        foreach (Process::query()->pendingInTurnOf($run)->orderBy('id')->get() as $process) {
            $process->addSubjects($command->subjects);
        }
    }
}
