<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\FinishProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Models\Process;

#[Handles(FinishProcessCommand::class)]
final readonly class FinishProcessHandler extends CommandHandler
{
    /**
     * Finishes the process with the output of the shell call.
     */
    public function handle(FinishProcessCommand $command, Process $process): void
    {
        $process->finish($command->call);
    }
}
