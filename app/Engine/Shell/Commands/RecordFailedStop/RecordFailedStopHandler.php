<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RecordFailedStop;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Models\Process;

#[Handles(RecordFailedStopCommand::class)]
final readonly class RecordFailedStopHandler extends CommandHandler
{
    /**
     * Records the failed stop of the process.
     */
    public function handle(Process $process): void
    {
        $process->failStop();
    }
}
