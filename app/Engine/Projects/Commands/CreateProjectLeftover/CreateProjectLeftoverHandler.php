<?php

declare(strict_types=1);

namespace App\Engine\Projects\Commands\CreateProjectLeftover;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Projects\Data\CreateProjectLeftoverData;
use App\Engine\Projects\Models\ProjectLeftover;

#[Handles(CreateProjectLeftoverCommand::class)]
final readonly class CreateProjectLeftoverHandler extends CommandHandler
{
    /**
     * What is left of the project the actor deletes.
     */
    public function handle(
        CreateProjectLeftoverCommand $command,
        Actor $actor,
        CreateProjectLeftoverData $data,
    ): ProjectLeftover {
        return ProjectLeftover::create($actor, $command->projectId, $data);
    }
}
