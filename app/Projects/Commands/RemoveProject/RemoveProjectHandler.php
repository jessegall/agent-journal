<?php

declare(strict_types=1);

namespace App\Projects\Commands\RemoveProject;

use App\Agents\AgentProjectAssignment;
use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Events\ProjectRemovalRequested;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\ProjectFolder;
use App\Projects\Models\ProjectWorktree;
use App\Projects\Project\ProjectService;

final readonly class RemoveProjectHandler implements CommandHandler
{
    public function __construct(private ProjectService $projects, private AgentProjectAssignment $assignment) {}

    public function handle(RemoveProjectCommand $command): void
    {
        $folder = ProjectFolder::findLockedOfProject($command->projectId);

        $this->projects->ask(new ProjectRemovalRequested($command->projectId));

        if (ProjectWorktree::hasRetainedIn($command->projectId)) {
            throw ProjectFolderRefused::worktreesRetained($command->projectId);
        }

        foreach (Agent::findWorkingIn($command->projectId) as $agent) {
            $this->assignment->leave($agent, $command->projectId);
        }

        $folder->remove();
    }
}
