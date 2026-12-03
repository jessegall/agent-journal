<?php

declare(strict_types=1);

namespace App\Projects;

use App\Access\Contracts\CurrentAuthorizer;
use App\Access\OwnerAuthorizerProvider;
use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Agents\Models\Agent;
use App\Agents\Policies\AgentPolicy;
use App\Projects\Contracts\AgentProjectService as AgentProjects;
use App\Projects\Contracts\ProjectDirectory as ProjectDirectoryContract;
use App\Projects\Data\ProjectData;
use App\Projects\Data\ProjectLocationData;
use App\Projects\Data\ProjectLocationPageData;
use App\Projects\Dtos\ProjectOwner;
use App\Projects\Dtos\ProjectSelection;
use App\Projects\Dtos\ProjectWorkspace;
use App\Projects\Enums\LocationRefusal;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Exceptions\ProjectLocationRefused;
use App\Projects\Models\Environment;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectFolder;
use Closure;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The journal's projects as a browser may choose them, read from the project rows, and the places an agent may be
 * started in: the installation's own environment and the folders connected machines linked.
 */
final readonly class ProjectDirectory implements ProjectDirectoryContract
{
    /**
     * Where an agent with no project works.
     */
    private const string SCRATCH_FOLDER = 'An empty folder of its own, in its container.';

    /**
     * The most start locations one page holds, as the new conversation dialog shows them.
     */
    public const int LOCATION_PAGE_MAXIMUM = 6;

    /**
     * The machine the installation's own environment is told apart by.
     */
    public const string INSTALLATION_MACHINE = 'This journal';

    private const int PROJECT_LOCATION_MAXIMUM = 100;

    public function __construct(
        private CurrentProject $projects,
        private CurrentActor $actors,
        private CurrentAuthorizer $authorizer,
        private AgentProjects $agentProjects,
        private OwnerAuthorizerProvider $owners,
    ) {}

    public function isListed(string $id): bool
    {
        foreach ($this->listed() as $project) {
            if ($project->id === $id) {
                return true;
            }
        }

        return false;
    }

    public function listed(): array
    {
        return array_map(
            fn (Project $project) => ProjectData::from([
                'id' => $project->id,
                'key' => $project->key,
                'label' => $project->label,
            ]),
            Project::findListed(),
        );
    }

    public function locations(string $search, string|null $cursor): ProjectLocationPageData
    {
        return $this->pageOfLocations($search, $cursor, self::LOCATION_PAGE_MAXIMUM);
    }

    public function locationsOfProject(string $projectId): ProjectLocationPageData
    {
        return $this->asOwnerAcrossProjects(fn () => $this->locationsWithin($projectId));
    }

    private function locationsWithin(string $projectId): ProjectLocationPageData
    {
        $selection = ProjectSelection::of($projectId);

        return $this->projects->within(
            $selection,
            fn () => $this->pageOfLocations('', null, self::PROJECT_LOCATION_MAXIMUM),
        );
    }

    private function pageOfLocations(string $search, string|null $cursor, int $limit): ProjectLocationPageData
    {
        if (! $this->canStartAgents()) {
            return $this->locationPage([], null);
        }

        $actor = $this->actors->actor();
        $owner = $this->owner($actor);

        if ($actor->isAgent() && $owner->isGlobal()) {
            return $this->locationPage([], null);
        }

        $installation = $this->installation($cursor, $search);

        return $this->locationPage($installation, null);
    }

    public function ownerLocations(string $search, string|null $cursor): ProjectLocationPageData
    {
        return $this->asOwnerAcrossProjects(fn () => $this->locations($search, $cursor));
    }

    /**
     * @param  list<ProjectLocationData>  $locations
     */
    private function locationPage(array $locations, string|null $nextCursor): ProjectLocationPageData
    {
        return ProjectLocationPageData::from([
            'locations' => $locations,
            'nextCursor' => $nextCursor,
            'scratchFolderDescription' => $this->scratchFolderDescription(),
        ]);
    }

    public function scratchFolderDescription(): string
    {
        return self::SCRATCH_FOLDER;
    }

    public function workspaceFor(
        string $sourceId,
        ProjectSourceType $sourceType,
        WorkspaceMode $mode,
    ): ProjectWorkspace {
        if (! $this->canStartAgents()) {
            throw ProjectLocationRefused::inaccessible();
        }

        return $this->workspaceAt($sourceId, $sourceType, $mode, $this->canUseProject(...));
    }

    public function ownerWorkspaceFor(
        string $sourceId,
        ProjectSourceType $sourceType,
        WorkspaceMode $mode,
    ): ProjectWorkspace {
        return $this->asOwnerAcrossProjects(fn () => $this->workspaceFor($sourceId, $sourceType, $mode));
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $read
     * @return T
     */
    private function asOwnerAcrossProjects(Closure $read): mixed
    {
        $actor = $this->actors->actor();

        if (! $actor->isUser() || ! $this->owners->isOwner($actor)) {
            throw ProjectLocationRefused::inaccessible();
        }

        return $this->projects->within(ProjectSelection::all(), $read);
    }

    public function assertUsable(ProjectWorkspace $workspace): void
    {
        $selection = ProjectSelection::of($workspace->projectId);

        $current = $this->projects->within(
            $selection,
            fn () => $this->usableWorkspace($workspace),
        );

        if ($current != $workspace) {
            throw ProjectLocationRefused::inaccessible();
        }
    }

    /**
     * @param  callable(string): bool  $admits
     */
    private function workspaceAt(
        string $sourceId,
        ProjectSourceType $sourceType,
        WorkspaceMode $mode,
        callable $admits,
    ): ProjectWorkspace {
        return match ($sourceType) {
            ProjectSourceType::Installation => $this->installationWorkspace($sourceId, $mode, $admits),
            ProjectSourceType::Folder => $this->folderWorkspace($sourceId, $mode, $admits),
        };
    }

    /**
     * The verified folder of an exported project, worked in directly or in an agent's worktree where it offers them.
     *
     * @throws ProjectLocationRefused
     */
    private function folderWorkspace(string $folderId, WorkspaceMode $mode, callable $admits): ProjectWorkspace
    {
        $folder = ProjectFolder::findReady($folderId);
        $isModeOffered = $mode === WorkspaceMode::Direct || $folder?->allows_worktrees === true;

        if ($folder === null || ! $isModeOffered || ! $admits($folder->project_id)) {
            throw ProjectLocationRefused::inaccessible();
        }

        return $folder->resolveWorkspace($mode);
    }

    /**
     * @throws ProjectLocationRefused
     */
    private function installationWorkspace(string $sourceId, WorkspaceMode $mode, callable $admits): ProjectWorkspace
    {
        $environment = $this->installationEnvironment($admits)->getOrThrow(ProjectLocationRefused::inaccessible());

        if ($environment->id !== $sourceId) {
            throw ProjectLocationRefused::inaccessible();
        }

        if ($mode === WorkspaceMode::Worktree) {
            $this->installationWorktreeRefusal()->forAll(
                fn (LocationRefusal $refusal) => throw ProjectLocationRefused::because($refusal),
            );
        }

        return $environment->installation_workspace->withMode($mode);
    }

    /**
     * The installation's own environment as a start location, when the viewer may use the journal's own project.
     *
     * @return Option<ProjectLocationData>
     */
    private function installationLocation(): Option
    {
        return $this->installationEnvironment($this->canUseProject(...))->map($this->installationLocationIn(...));
    }

    /**
     * Why an agent of the journal's own environment cannot work in a worktree of its own: no project is mounted into
     * an agent's container yet.
     *
     * @return Option<LocationRefusal>
     */
    private function installationWorktreeRefusal(): Option
    {
        return new Some(LocationRefusal::WorktreeUnproved);
    }

    /**
     * The default environment of the journal's own project, when the viewer may use that project.
     *
     * @return Option<Environment>
     */
    private function installationEnvironment(callable $admits): Option
    {
        return Project::findLocalWhenMade()
            ->filter(fn (Project $project) => $admits($project->id))
            ->map(fn (Project $project) => Environment::findDefaultOf($project->id));
    }

    /**
     * Whether the acting actor may make agents at all, as the commands that make one require.
     */
    private function canStartAgents(): bool
    {
        return $this->authorizer->filterActions(AgentPolicy::class, Agent::class, [AccessType::Create]) !== [];
    }

    /**
     * Whether the viewer may use the project: the selection shows it, and an agent stays in its own project.
     */
    private function canUseProject(string $projectId): bool
    {
        $actor = $this->actors->actor();

        return $this->projects->selection()->includes($projectId)
            && (! $actor->isAgent() || $this->agentProjects->projectOf($actor->id)->key() === $projectId);
    }

    /**
     * Whether the location's project, environment or machine holds the search, without regard to case.
     */
    private static function holds(ProjectLocationData $location, string $search): bool
    {
        $words = trim($search);

        return $words === ''
            || mb_stripos($location->label, $words) !== false
            || mb_stripos($location->environment, $words) !== false
            || mb_stripos($location->machine, $words) !== false;
    }

    private function owner(ActorReference $actor): ProjectOwner
    {
        if (! $actor->isAgent()) {
            return ProjectOwner::global();
        }

        return $this->agentProjects->projectOf($actor->id);
    }

    /**
     * @return array{}|array{ProjectLocationData}
     */
    private function installation(string|null $cursor, string $search): array
    {
        if ($cursor !== null) {
            return [];
        }

        return $this->installationLocation()
            ->filter(fn (ProjectLocationData $location) => self::holds($location, $search))
            ->map(fn (ProjectLocationData $location) => [$location])
            ->getOrElse([]);
    }

    private function usableWorkspace(ProjectWorkspace $workspace): ProjectWorkspace
    {
        return $this->workspaceAt(
            $workspace->sourceId,
            $workspace->sourceType,
            $workspace->mode,
            static fn (string $projectId) => $projectId === $workspace->projectId,
        );
    }

    private function installationLocationIn(Environment $environment): ProjectLocationData
    {
        $worktreeRefusal = $this->installationWorktreeRefusal();
        $hasWorktree = $worktreeRefusal->isEmpty();

        $label = Project::findForId($environment->project_id)->label;
        $modes = $hasWorktree ? WorkspaceMode::cases() : [WorkspaceMode::Direct];
        $orElse = $worktreeRefusal->map(fn (LocationRefusal $reason) => $reason->text())->getOrElse(null);

        return new ProjectLocationData(
            ProjectSourceType::Installation,
            $environment->id,
            $label,
            $environment->label,
            self::INSTALLATION_MACHINE,
            true,
            $hasWorktree,
            $modes,
            null,
            $orElse,
            null,
        );
    }
}
