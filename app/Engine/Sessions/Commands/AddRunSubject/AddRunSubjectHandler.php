<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\AddRunSubject;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Models\Process;

#[Handles(AddRunSubjectCommand::class)]
final readonly class AddRunSubjectHandler extends CommandHandler
{
    /**
     * Adds the subject to those of the turn, and to those of each process the turn started that still runs.
     */
    public function handle(AddRunSubjectCommand $command, DriverRun $run): void
    {
        $run->addSubject($command->subject);

        foreach (Process::query()->pendingInTurnOf($run)->orderBy('id')->lockForChange()->get() as $process) {
            $process->addSubject($command->subject);
        }
    }
}
