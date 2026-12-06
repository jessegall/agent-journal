<?php

declare(strict_types=1);

namespace App\Projects\Commands\RemoveProject;

use App\Agents\AgentProjectAssignment;
use App\Agents\Models\Agent;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Events\ProjectRemovalRequested;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\ProjectWorktree;
use App\Projects\Project\ProjectService;
use App\Resolvers\Projects\HostMachineFolderResolver;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class RemoveProjectHandler implements CommandHandler
{
    public function __construct(
        private ProjectService $projects,
        private AgentProjectAssignment $assignment,
        #[Resolver(lock: true)]
        private ProjectFolderResolver $projectFolderResolver,
        #[Resolver(lock: true)]
        private HostMachineFolderResolver $hostMachineFolderResolver,
    ) {}

    public function handle(RemoveProjectCommand $command): void
    {
        $folder = $this->projectFolderResolver->destination($command->projectId)->optional()->resolve()->getOrElse(null);
        $linked = $this->hostMachineFolderResolver->linkedOfProject($command->projectId)->optional()->resolve()->getOrElse(null);

        if ($folder === null && $linked === null) {
            throw ProjectFolderRefused::nothingToRemove($command->projectId);
        }

        $this->projects->request(new ProjectRemovalRequested($command->projectId));

        if (ProjectWorktree::hasRetainedIn($command->projectId)) {
            throw ProjectFolderRefused::worktreesRetained($command->projectId);
        }

        foreach (Agent::findWorkingIn($command->projectId) as $agent) {
            $this->assignment->leave($agent, $command->projectId);
        }

        $folder?->remove();
        $linked?->remove();
    }
}
