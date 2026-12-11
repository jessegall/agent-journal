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
     * Asks the run's program to stop its turn.
     */
    public function handle(DriverRun $run): void
    {
        $run->requestStop();
    }
}
