<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Projects\Contracts\ProjectContract;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Enums\BundleSource;
use Domain\Projects\ProjectBundleFilters;
use Domain\Projects\ProjectFilters;
use Domain\Terminals\Exceptions\MachineStartRefused;
use Domain\Terminals\Models\TerminalChat;

/**
 * Finds the project a live run is allowed to send to its user's machine.
 */
final readonly class MachineStartProject
{
    public function __construct(
        private ProjectsApi $projects,
        private DriverRunStore $runs,
        private ActorUserReader $users,
    ) {}

    /**
     * The selected project when it belongs to the machine's user.
     *
     * @param  RunOrigin  $origin
     * @param  string  $ownerId
     * @param  Option<string>  $requestedProject
     * @return ProjectContract
     */
    public function forOwner(RunOrigin $origin, string $ownerId, Option $requestedProject = new None()): ProjectContract
    {
        $project = $requestedProject->map($this->projects->findOrFailById(...))
            ->getOrCall(fn (): ProjectContract => $this->projectAt($origin));

        return $this->ownedBy($project, $ownerId);
    }

    /**
     * The named project when its files belong to the machine's user.
     */
    public function selectedFor(string $projectId, string $ownerId): ProjectContract
    {
        $project = $this->projects->findOrFailById($projectId);

        return $this->ownedBy($project, $ownerId);
    }

    /**
     * Refuses a project of another user even when its record is readable.
     */
    private function ownedBy(ProjectContract $project, string $ownerId): ProjectContract
    {
        if ($this->users->userIdOf($project->actorId) !== $ownerId) {
            throw MachineStartRefused::projectMissing();
        }

        return $project;
    }

    /**
     * The terminal that holds the source files, or the server for a mounted project.
     *
     * @param  RunOrigin  $origin
     * @param  ProjectContract  $project
     * @param  bool  $returnToProject
     * @param  Option<string>  $requestedCommit
     * @return BundleSource
     */
    public function sourceOf(
        RunOrigin $origin,
        ProjectContract $project,
        bool $returnToProject,
        Option $requestedCommit = new None(),
    ): BundleSource {
        foreach ($requestedCommit as $commit) {
            $filters = ProjectBundleFilters::forProject($project->id)->withStoredCommit($commit);

            if ($this->projects->findBundles($filters)->isNotEmpty()) {
                return BundleSource::Depot;
            }
        }

        if ($returnToProject) {
            return BundleSource::Project;
        }

        foreach (TerminalChat::query()->forRun($origin->runId)->option() as $chat) {
            if ($chat->isConnectedOn($origin->runId) && ! $chat->isGoneAt(now())) {
                return BundleSource::Terminal;
            }

            throw MachineStartRefused::sourceOffline();
        }

        return BundleSource::Server;
    }

    /**
     * Whether the selected project is separate from the caller's checkout.
     *
     * @param  RunOrigin  $origin
     * @param  ProjectContract  $project
     * @param  Option<string>  $requestedProject
     * @return bool
     */
    public function usesAnotherProject(
        RunOrigin $origin,
        ProjectContract $project,
        Option $requestedProject = new None(),
    ): bool {
        if ($requestedProject->isEmpty()) {
            return false;
        }

        $projectId = $project->id;

        return $this->fromOrigin($origin)->map(static fn (ProjectContract $current): string => $current->id)
            ->filter(static fn (string $id): bool => $id === $projectId)->isEmpty();
    }

    /**
     * The project open in the current run.
     */
    private function projectAt(RunOrigin $origin): ProjectContract
    {
        return $this->fromOrigin($origin)->getOrThrow(MachineStartRefused::projectMissing());
    }

    /**
     * Uses the terminal chat's project or the checkout mounted in the run.
     *
     * @param  RunOrigin  $origin
     * @return Option<ProjectContract>
     */
    private function fromOrigin(RunOrigin $origin): Option
    {
        $terminal = TerminalChat::query()->forRun($origin->runId)->option();

        foreach ($terminal as $chat) {
            return $this->projects->findById($chat->project_id);
        }

        $run = $this->runs->findById($origin->runId)->getOrThrow(MachineStartRefused::projectMissing());
        $filters = ProjectFilters::mountedBy($run);

        return $this->projects->findFirst($filters);
    }
}
