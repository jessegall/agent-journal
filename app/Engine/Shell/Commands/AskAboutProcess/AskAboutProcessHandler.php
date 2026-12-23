<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\AskAboutProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Models\Process;

#[Handles(AskAboutProcessCommand::class)]
final readonly class AskAboutProcessHandler extends CommandHandler
{
    /**
     * Asks the agent about the process.
     */
    public function handle(AskAboutProcessCommand $command, Process $process): void
    {
        $process->askWhetherNeeded($command->minutesLeft);
    }
}
