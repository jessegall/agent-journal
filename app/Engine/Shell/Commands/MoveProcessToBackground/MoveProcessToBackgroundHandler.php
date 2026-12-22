<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\MoveProcessToBackground;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Models\Process;

#[Handles(MoveProcessToBackgroundCommand::class)]
final readonly class MoveProcessToBackgroundHandler extends CommandHandler
{
    /**
     * Moves the running shell command to the background.
     */
    public function handle(MoveProcessToBackgroundCommand $command, Process $process): void
    {
        $process->moveToBackground($command->name);
    }
}
