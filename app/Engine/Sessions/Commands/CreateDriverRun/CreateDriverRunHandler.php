<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\CreateDriverRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Models\DriverRun;

#[Handles(CreateDriverRunCommand::class)]
final readonly class CreateDriverRunHandler extends CommandHandler
{
    /**
     * Creates the driver run for the actor.
     */
    public function handle(CreateDriverRunCommand $command, Actor $actor): DriverRun
    {
        return DriverRun::create(
            $actor,
            $command->subject,
            $command->tokenHash,
            $command->driver,
            $command->type,
            $command->workingFolder,
        );
    }
}
