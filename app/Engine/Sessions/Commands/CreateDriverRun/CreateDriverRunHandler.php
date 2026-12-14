<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\CreateDriverRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Dtos\CreateDriverRun;
use App\Engine\Sessions\Models\DriverRun;

#[Handles(CreateDriverRunCommand::class)]
final readonly class CreateDriverRunHandler extends CommandHandler
{
    /**
     * Creates the driver run for the actor.
     */
    public function handle(CreateDriverRunCommand $command, Actor $actor): DriverRun
    {
        $data = CreateDriverRun::from([
            'subject' => $command->subject,
            'tokenHash' => $command->tokenHash,
            'driver' => $command->driver,
            'type' => $command->type,
            'workingFolder' => $command->workingFolder,
        ]);

        return DriverRun::create($actor, $data);
    }
}
