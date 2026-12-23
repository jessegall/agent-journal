<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\LeaveCutOffRun;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\DriverRun;

#[Handles(LeaveCutOffRunCommand::class)]
final readonly class LeaveCutOffRunHandler extends CommandHandler
{
    /**
     * Leaves the cut-off run as it ended.
     */
    public function handle(LeaveCutOffRunCommand $command, DriverRun $run): void
    {
        $run->leaveCutOff();
    }
}
