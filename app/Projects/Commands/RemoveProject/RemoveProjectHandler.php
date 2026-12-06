<?php

declare(strict_types=1);

namespace App\Projects\Commands\RemoveProject;

use App\Agents\AgentProjectAssignment;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Events\ProjectRemovalRequested;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\HostMachineFolder;
use App\Projects\Models\ProjectFolder;
use App\Projects\Project\ProjectService;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Projects\HostMachineFolderResolver;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Resolvers\Projects\ProjectWorktreeResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;

final readonly class RemoveProjectHandler implements CommandHandler
{
    /**
     * @param  ProjectFolderResolver<ProjectFolder>  $folder
     * @param  HostMachineFolderResolver<HostMachineFolder>  $machine
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private ProjectFolderResolver $folder,

        #[Locked]
        private HostMachineFolderResolver $machine,

        #[Resolver]
        private ProjectWorktreeResolver $worktree,

        #[Resolver]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private ProjectService $projects,
        private AgentProjectAssignment $assignment,

    ) {}

    public function handle(RemoveProjectCommand $command): void
    {
        $folder = $this->folder->forProject($command->projectId)->optional()->resolve();
        $linked = $this->machine->linkedForProject($command->projectId)->optional()->resolve();

        if ($folder->isEmpty() && $linked->isEmpty()) {
            throw ProjectFolderRefused::nothingToRemove($command->projectId);
        }

        $this->projects->request(new ProjectRemovalRequested($command->projectId));

        if ($this->worktree->hasRetainedIn($command->projectId)->resolve()) {
            throw ProjectFolderRefused::worktreesRetained($command->projectId);
        }

        foreach ($this->agent->workingIn($command->projectId)->resolve() as $agent) {
            $this->assignment->leave($agent, $command->projectId);
        }

        $folder->forAll(static fn (ProjectFolder $removed) => $removed->remove());
        $linked->forAll(static fn (HostMachineFolder $removed) => $removed->remove());
    }
}
