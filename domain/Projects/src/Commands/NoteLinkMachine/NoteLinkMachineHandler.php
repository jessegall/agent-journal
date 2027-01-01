<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\NoteLinkMachine;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\NoteLinkMachineData;
use Domain\Projects\Models\Project;

#[Handles(NoteLinkMachineCommand::class)]
final readonly class NoteLinkMachineHandler extends CommandHandler
{
    /**
     * Notes it on the links of the folder.
     */
    public function handle(Project $project, NoteLinkMachineData $data): Project
    {
        $project->noteLinkMachine($data);

        return $project;
    }
}
