<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RecordProcessWait;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Models\Process;

#[Handles(RecordProcessWaitCommand::class)]
final readonly class RecordProcessWaitHandler extends CommandHandler
{
    /**
     * Stops or starts the clock of the process.
     */
    public function handle(RecordProcessWaitCommand $command, Process $process): void
    {
        $process->recordWait($command->isWaiting);
    }
}
