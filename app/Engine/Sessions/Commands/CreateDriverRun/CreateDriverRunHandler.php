<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Commands\CreateDriverRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Dto\CreateDriverRunData;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\RunSubjectReader;

#[Handles(CreateDriverRunCommand::class)]
final readonly class CreateDriverRunHandler extends CommandHandler
{
    public function __construct(private RunSubjectReader $subjects) {}

    /**
     * Creates the driver run for the actor.
     */
    public function handle(CreateDriverRunCommand $command, Actor $actor): DriverRun
    {
        $data = new CreateDriverRunData(
            subject: $this->subjects->subjectOf($command->inboxId),
            tokenHash: $command->tokenHash,
            driver: $command->driver,
            type: $command->type,
            workingFolder: $command->workingFolder,
            programImage: $command->programImage,
            folderKey: $command->folderKey,
        );

        return DriverRun::create($actor, $data);
    }
}
