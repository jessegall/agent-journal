<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ChangeProjectCopy;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\ChangeProjectCopyData;
use Domain\Projects\Models\Project;

/**
 * Saves the project owner's choices for new copies.
 */
#[Handles(ChangeProjectCopyCommand::class)]
final readonly class ChangeProjectCopyHandler extends CommandHandler
{
    public function __construct(private UserActorType $users) {}

    /**
     * The project after its settings are saved.
     */
    public function handle(Project $project, ChangeProjectCopyData $data, Actor $actor): Project
    {
        $project->changeCopy($actor, $data, $this->users);

        return $project;
    }
}
