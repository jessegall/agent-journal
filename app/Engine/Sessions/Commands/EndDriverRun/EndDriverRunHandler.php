<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\EndDriverRun;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\DriverRun;

#[Handles(EndDriverRunCommand::class)]
final readonly class EndDriverRunHandler extends CommandHandler
{
    /**
     * Ends the driver run: its token stops working and its hook calls stay.
     */
    public function handle(EndDriverRunCommand $command, DriverRun $run): void
    {
        if ($command->hasFailed) {
            $run->fail($command->contextPercent);

            return;
        }

        $run->end($command->contextPercent);
    }
}
