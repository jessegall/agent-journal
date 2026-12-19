<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\SwitchProjectStorage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;

#[Handles(SwitchProjectStorageCommand::class)]
final readonly class SwitchProjectStorageHandler extends CommandHandler
{
    /**
     * The storage the project works in now.
     */
    public function handle(Project $project, ProjectStorage $storage): ProjectStorage
    {
        return $project->switchStorage($storage);
    }
}
