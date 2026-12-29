<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\FinishShellCall;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;

#[Handles(FinishShellCallCommand::class)]
final readonly class FinishShellCallHandler extends CommandHandler
{
    /**
     * Finishes the process with what its command printed.
     */
    public function handle(Process $process, FinishProcessData $data): void
    {
        $process->finish($data);
    }
}
