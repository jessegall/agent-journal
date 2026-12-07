<?php

declare(strict_types=1);

namespace App\Projects\Commands\RemoveProject;

use App\Agents\AgentProjectAssignment;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\RequestProjectRemoval\RequestProjectRemovalCommand;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\HostMachineFolder;
use App\Projects\Models\ProjectFolder;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Projects\ProjectResolver;
use App\Projects\Models\Project;
use PhpOption\Option;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Resolvers\Projects\ProjectWorktreeResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;

#[Atomic]
final readonly class RemoveProjectHandler implements CommandHandler
{
    /**
     * @param  ProjectFolderResolver<ProjectFolder>  $folder
     * @param  ProjectResolver<Project>  $project
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ProjectFolderResolver $folder,

        #[Bind, Lock, Load('linkedFolder')]
        private ProjectResolver $project,

        #[Resolver]
        private ProjectWorktreeResolver $worktree,

        #[Resolver]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private AgentProjectAssignment $assignment,

    ) {}

    /**
     * @return \Generator<int, mixed, mixed, void>
     */
    public function handle(RemoveProjectCommand $command): \Generator
    {
        $folder = $this->folder->forProject($command->projectId)->optional()->resolve();
        $linked = Option::fromValue($this->project->resolve()->linkedFolder);

        if ($folder->isEmpty() && $linked->isEmpty()) {
            throw ProjectFolderRefused::nothingToRemove($command->projectId);
        }

        yield new RequestProjectRemovalCommand($command->projectId);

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
