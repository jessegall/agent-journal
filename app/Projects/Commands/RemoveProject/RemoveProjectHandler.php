<?php

declare(strict_types=1);

namespace App\Projects\Commands\RemoveProject;

use App\Agents\Data\AgentProjectSetData;
use App\Agents\Models\Agent;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\RequestProjectRemoval\RequestProjectRemovalCommand;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\HostMachineFolder;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectFolder;
use App\Projects\Models\ProjectWorktree;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Resolvers\Projects\ProjectResolver;
use App\Resolvers\Projects\ProjectWorktreeResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Illuminate\Support\Collection;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(ProjectFolder::class, new PredicateScope('forProject', new Bind('projectId')))]

#[Scoped(Agent::class, new PredicateScope('projectRemovalBatch', new Bind('projectId')))]

#[Scoped(ProjectWorktree::class, [
    new PredicateScope('inProject', new Bind('projectId')),
    new PredicateScope('retained'),
])]

// ----------[ Attributes ]----------

#[Atomic]

final readonly class RemoveProjectHandler implements CommandHandler
{
    /**
     * @param  ProjectFolderResolver<Option<ProjectFolder>>  $folder
     * @param  ProjectResolver<Project>  $project
     * @param  ProjectWorktreeResolver<Collection<int, ProjectWorktree>>  $worktrees
     * @param  AgentResolver<Collection<int, Agent>>  $agents
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private ProjectFolderResolver $folder,

        #[Bind, Lock, Load('linkedFolder')]
        private ProjectResolver $project,

        #[Resolve(Resolve::COLLECTION)]
        private ProjectWorktreeResolver $worktrees,

        #[Resolve(Resolve::COLLECTION)]
        private AgentResolver $agents,

    ) {}

    /**
     * @return \Generator<int, mixed, mixed, void>
     */
    public function handle(RemoveProjectCommand $command): \Generator
    {
        $folder = $this->folder->resolve();

        $linked = $this->linkedFolder();

        $projectId = $command->projectId;

        if ($this->hasNoAttachedFolders($folder, $linked)) {
            throw ProjectFolderRefused::nothingToRemove($projectId);
        }

        yield new RequestProjectRemovalCommand($projectId);

        if ($this->worktrees->exists()) {
            throw ProjectFolderRefused::worktreesRetained($projectId);
        }

        $this->removeFolders($projectId, $folder, $linked);
    }

    /** @return Option<HostMachineFolder> */
    private function linkedFolder(): Option
    {
        $project = $this->project->resolve();

        return Option::fromValue($project->linkedFolder);
    }

    /**
     * @param  Option<ProjectFolder>  $folder
     * @param  Option<HostMachineFolder>  $linked
     */
    private function removeFolders(string $projectId, Option $folder, Option $linked): void
    {
        foreach ($this->agents->resolve() as $agent) {
            $projects = AgentProjectSetData::ofAgent($agent->id)->withoutProject($projectId);
            $agent->setProjects($projects);
        }

        $folder->forAll(static fn (ProjectFolder $removed) => $removed->remove());
        $linked->forAll(static fn (HostMachineFolder $removed) => $removed->remove());
    }

    /**
     * @param  \PhpOption\Option<*>  $folder
     * @param  \PhpOption\Option<*>  $linked
     */
    private function hasNoAttachedFolders(\PhpOption\Option $folder, \PhpOption\Option $linked): bool
    {
        return $folder->isEmpty() && $linked->isEmpty();
    }
}
