<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\FinishProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;

#[Handles(FinishProcessCommand::class)]
final readonly class FinishProcessHandler extends CommandHandler
{
    /**
     * Finishes the process.
     */
    public function handle(Process $process, FinishProcessData $data): void
    {
        $process->finish($data);
    }
}
