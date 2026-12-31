<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\StopDriverRun;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\DriverRun;

#[Handles(StopDriverRunCommand::class)]
final readonly class StopDriverRunHandler extends CommandHandler
{
    /**
     * Requests that the run's driver stop the turn.
     */
    public function handle(StopDriverRunCommand $command, DriverRun $run): void
    {
        $run->requestStop($command->work, $command->turnId);
    }
}
