<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\RecordSilentProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Models\Process;

#[Handles(RecordSilentProcessCommand::class)]
final readonly class RecordSilentProcessHandler extends CommandHandler
{
    /**
     * Records it on the process.
     */
    public function handle(Process $process): void
    {
        $process->recordSilence();
    }
}
