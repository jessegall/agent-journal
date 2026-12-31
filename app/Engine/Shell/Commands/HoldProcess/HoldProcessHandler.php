<?php

declare(strict_types=1);

namespace App\Engine\Shell\Commands\HoldProcess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Shell\Models\Process;

#[Handles(HoldProcessCommand::class)]
final readonly class HoldProcessHandler extends CommandHandler
{
    /**
     * Has the process wait for the new container of its agent.
     */
    public function handle(Process $process): void
    {
        $process->awaitNewContainer();
    }
}
