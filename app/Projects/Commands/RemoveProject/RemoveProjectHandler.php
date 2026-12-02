<?php

declare(strict_types=1);

namespace App\Projects\Commands\RemoveProject;

use App\Bus\Contracts\CommandHandler;
use App\Connections\Events\ProjectRemovalRequested;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\ProjectFolder;
use App\Projects\Models\ProjectWorktree;
use App\Projects\ProjectService;

final readonly class RemoveProjectHandler implements CommandHandler
{
    public function __construct(private ProjectService $projects) {}

    public function handle(RemoveProjectCommand $command): void
    {
        $folder = ProjectFolder::findLockedOfProject($command->projectId);

        $this->projects->ask(new ProjectRemovalRequested($command->projectId));

        if (ProjectWorktree::hasRetainedIn($command->projectId)) {
            throw ProjectFolderRefused::worktreesRetained($command->projectId);
        }

        $this->projects->endGrantsOf($command->projectId);
        $folder->remove();
    }
}
