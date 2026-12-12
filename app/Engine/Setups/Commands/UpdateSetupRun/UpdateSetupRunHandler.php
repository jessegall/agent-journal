<?php

declare(strict_types=1);

namespace App\Engine\Setups\Commands\UpdateSetupRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Setups\Data\UpdateSetupRunData;
use App\Engine\Setups\Models\SetupRun;

#[Handles(UpdateSetupRunCommand::class)]
final readonly class UpdateSetupRunHandler extends CommandHandler
{
    /**
     * Applies the change to the actor's run through the setup, creating the run at its first change.
     */
    public function handle(UpdateSetupRunCommand $command, Actor $actor, UpdateSetupRunData $data): SetupRun
    {
        $run = SetupRun::query()->ofActorAndSetup($command->authenticatedActorId, $command->setup)->option();

        if ($run->isEmpty()) {
            return SetupRun::create($actor, $command->setup, $data);
        }

        $run->get()->updateWith($data);

        return $run->get();
    }
}
