<?php

declare(strict_types=1);

namespace App\Engine\Setups\Commands\RecordSetupProgress;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Setups\Data\RecordSetupProgressData;
use App\Engine\Setups\Models\SetupRun;

#[Handles(RecordSetupProgressCommand::class)]
final readonly class RecordSetupProgressHandler extends CommandHandler
{
    /**
     * Applies the change to the actor's run through the setup, creating the run at its first change.
     */
    public function handle(RecordSetupProgressCommand $command, Actor $actor, RecordSetupProgressData $data): SetupRun
    {
        $run = SetupRun::query()->ofActorAndSetup($command->authenticatedActorId, $command->setup)->option();

        if ($run->isEmpty()) {
            return SetupRun::create($actor, $command->setup, $data);
        }

        $run->get()->updateWith($data);

        return $run->get();
    }
}
