<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\KeepProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Models\Process;

#[Handles(KeepProcessCommand::class)]
final readonly class KeepProcessHandler extends CommandHandler
{
    /**
     * Starts the time of the process again.
     */
    public function handle(Process $process): void
    {
        $process->keep();
    }
}
