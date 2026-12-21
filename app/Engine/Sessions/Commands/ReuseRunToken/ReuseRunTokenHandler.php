<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\ReuseRunToken;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\DriverRun;

#[Handles(ReuseRunTokenCommand::class)]
final readonly class ReuseRunTokenHandler extends CommandHandler
{
    /**
     * Lets the driver's token name this run from now on.
     */
    public function handle(ReuseRunTokenCommand $command, DriverRun $run): void
    {
        $run->reuseToken($command->tokenHash);
    }
}
