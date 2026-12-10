<?php

declare(strict_types=1);

namespace App\Projects\Commands\RemoveProject;

use App\Agents\Commands\KeepAgentProjects\KeepAgentProjectsCommand;
use App\Agents\Models\Agent;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\RequestProjectRemoval\RequestProjectRemovalCommand;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\HostMachineFolder;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectFolder;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Optional;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * @deprecated
 */
#[Atomic]

final readonly class RemoveProjectHandler implements CommandHandler
{
    /**
     * @param  ProjectFolderResolver<Option<ProjectFolder>>  $folder
     * @param  ProjectResolver<Project>  $project
     * @param  AgentResolver<Collection<int, Agent>>  $agents
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private ProjectFolderResolver $folder,

        #[Lock, Load('linkedFolder')]
        private ProjectResolver $project,

        #[Many]
        private AgentResolver $agents,

    ) {}

    /**
     * @return \Generator<int, mixed, mixed, void>
     */
    public function handle(RemoveProjectCommand $command): \Generator
    {
        $folder = $this->folder->forProject($command->projectId)->resolve();

        $linked = $this->linkedFolder($command);

        $projectId = $command->projectId;

        if ($this->hasNoAttachedFolders($folder, $linked)) {
            throw ProjectFolderRefused::nothingToRemove($projectId);
        }

        yield new RequestProjectRemovalCommand($projectId);

        if ($this->project->byId($command->projectId)->resolve()->hasRetainedProjectWorktrees()) {
            throw ProjectFolderRefused::worktreesRetained($projectId);
        }

        foreach ($this->agents->projectRemovalBatch($command->projectId)->resolve() as $agent) {
            $projects = $agent->project_set->withoutProject($projectId);

            yield new KeepAgentProjectsCommand($agent->id, $projects);
        }

        $this->removeFolders($folder, $linked);
    }

    /** @return Option<HostMachineFolder> */
    private function linkedFolder(RemoveProjectCommand $command): Option
    {
        $project = $this->project->byId($command->projectId)->resolve();

        return Option::fromValue($project->linkedFolder);
    }

    /**
     * @param  Option<ProjectFolder>  $folder
     * @param  Option<HostMachineFolder>  $linked
     */
    private function removeFolders(Option $folder, Option $linked): void
    {
        $folder->forAll(static fn (ProjectFolder $removed) => $removed->remove());
        $linked->forAll(static fn (HostMachineFolder $removed) => $removed->remove());
    }

    /**
     * @param  \PhpOption\Option<*>  $folder
     * @param  \PhpOption\Option<*>  $linked
     */
    private function hasNoAttachedFolders(Option $folder, Option $linked): bool
    {
        return $folder->isEmpty() && $linked->isEmpty();
    }
}
