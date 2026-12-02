<?php

declare(strict_types=1);

namespace App\Projects\Commands\RemoveProject;

use App\Bus\Contracts\CommandHandler;
use App\Events\Connections\ProjectRemovalRequested;
use App\Models\Projects\ProjectFolder;
use App\Projects\ProjectService;

final readonly class RemoveProjectHandler implements CommandHandler
{
    public function __construct(private ProjectService $projects) {}

    public function handle(RemoveProjectCommand $command): void
    {
        $folder = ProjectFolder::findLockedOfProject($command->projectId);

        $this->projects->ask(new ProjectRemovalRequested($command->projectId));
        $this->projects->endGrantsOf($command->projectId);
        $folder->remove();
    }
}
