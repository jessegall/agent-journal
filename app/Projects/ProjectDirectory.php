<?php

declare(strict_types=1);

namespace App\Projects;

use App\Access\Contracts\CurrentAuthorizer;
use App\Access\OwnerAuthorizerProvider;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Connections\Enums\BindingReadiness;
use App\Hosts\ArrangementSetting;
use App\Models\Agents\Agent;
use App\Models\Projects\Environment;
use App\Models\Projects\Host;
use App\Models\Projects\Project;
use App\Models\Projects\ProjectBinding;
use App\Models\Projects\ProjectImport;
use App\Policies\AgentPolicy;
use App\Projects\Contracts\AgentProjects;
use App\Projects\Contracts\ProjectDirectory as ProjectDirectoryContract;
use App\Projects\Data\ProjectData;
use App\Projects\Data\ProjectLocationData;
use App\Projects\Data\ProjectLocationPageData;
use App\Projects\Enums\LocationRefusal;
use App\Projects\Enums\ProjectSourceType;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Exceptions\ProjectLocationRefused;
use App\Projects\Values\ProjectWorkspace;
use App\Values\ProjectOwner;
use App\Values\ProjectSelection;
use Carbon\CarbonImmutable;
use Closure;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The journal's projects as a browser may choose them, read from the project rows, and the places an agent may be
 * started in: the installation's own environment and the folders connected machines linked.
 */
final readonly class ProjectDirectory implements ProjectDirectoryContract
{
    /**
     * The most start locations one page holds, as the new conversation dialog shows them.
     */
    public const int LOCATION_PAGE_MAXIMUM = 6;

    /**
     * The machine the installation's own environment is told apart by.
     */
    public const string INSTALLATION_MACHINE = 'This journal';

    private const string IMPORT_CURSOR_PREFIX = 'imports:';

    private const int PROJECT_LOCATION_MAXIMUM = 100;

    public function __construct(
        private CurrentProject $projects,
        private CurrentActor $actors,
        private CurrentAuthorizer $authorizer,
        private AgentProjects $agentProjects,
        private ArrangementSetting $arrangement,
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
        return $this->asOwnerAcrossProjects(fn () => $this->projects->within(
            ProjectSelection::of($projectId),
            fn () => $this->pageOfLocations('', null, self::PROJECT_LOCATION_MAXIMUM),
        ));
    }

    private function pageOfLocations(string $search, string|null $cursor, int $limit): ProjectLocationPageData
    {
        if (! $this->canStartAgents()) {
            return $this->locationPage([], null);
        }

        $actor = $this->actors->actor();
        $owner = $actor->isAgent() ? $this->agentProjects->projectOf($actor->id) : ProjectOwner::global();

        if ($actor->isAgent() && $owner->isGlobal()) {
            return $this->locationPage([], null);
        }

        $installation = $cursor === null ? $this->installationLocation()
            ->filter(fn (ProjectLocationData $location) => self::holds($location, $search))
            ->map(fn (ProjectLocationData $location) => [$location])
            ->getOrElse([]) : [];

        $projectId = $owner->isGlobal() ? null : $owner->projectId();
        $locations = $installation;
        $importCursor = null;

        if (str_starts_with((string) $cursor, self::IMPORT_CURSOR_PREFIX)) {
            $importCursor = substr((string) $cursor, strlen(self::IMPORT_CURSOR_PREFIX));
        } else {
            $bindings = ProjectBinding::findStartLocationsAfter(
                $search,
                $projectId,
                $limit - count($installation),
                $cursor,
            );

            $locations = [
                ...$locations,
                ...array_map($this->bindingLocation(...), array_values($bindings->items())),
            ];

            $next = $bindings->nextCursor();

            if ($next !== null) {
                return $this->locationPage($locations, $next->encode());
            }
        }

        $space = $limit - count($locations);
        $imports = ProjectImport::findStartLocationsAfter($search, $projectId, max(1, $space), $importCursor);

        if ($space === 0) {
            return $this->locationPage($locations, $imports->isEmpty() ? null : self::IMPORT_CURSOR_PREFIX);
        }

        $next = $imports->nextCursor();

        return $this->locationPage(
            [...$locations, ...array_map($this->importLocation(...), array_values($imports->items()))],
            $next === null ? null : self::IMPORT_CURSOR_PREFIX.$next->encode(),
        );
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
        return $this->arrangement->scratchFolderDescription();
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
        $current = $this->projects->within(
            ProjectSelection::of($workspace->projectId),
            fn () => $this->workspaceAt(
                $workspace->sourceId,
                $workspace->sourceType,
                $workspace->mode,
                static fn (string $projectId) => $projectId === $workspace->projectId,
            ),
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
            ProjectSourceType::Binding => $this->bindingWorkspace($sourceId, $mode, $admits),
            ProjectSourceType::Import => $this->importWorkspace($sourceId, $mode, $admits),
        };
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

        $this->arrangement->installationRefusal()->forAll(
            fn (LocationRefusal $refusal) => throw ProjectLocationRefused::because($refusal),
        );

        if ($mode === WorkspaceMode::Worktree) {
            $this->installationWorktreeRefusal()->forAll(
                fn (LocationRefusal $refusal) => throw ProjectLocationRefused::because($refusal),
            );
        }

        return $environment->installation_workspace->withMode($mode);
    }

    /**
     * The ready import the starter named, on the journal host whose volume holds it; one not yet published reads as
     * unavailable.
     *
     * @throws ProjectLocationRefused
     */
    private function importWorkspace(string $sourceId, WorkspaceMode $mode, callable $admits): ProjectWorkspace
    {
        $import = ProjectImport::findWithHost($sourceId);

        if ($import === null || $import->project_id === null || ! $admits($import->project_id)) {
            throw ProjectLocationRefused::inaccessible();
        }

        if (! $import->isReady() || $import->environment_id === null) {
            throw ProjectLocationRefused::because(LocationRefusal::ImportsUnavailable);
        }

        $refusal = self::importRefusal($import);

        if ($refusal !== null) {
            throw ProjectLocationRefused::because($refusal);
        }

        return new ProjectWorkspace(
            $import->project_id,
            $import->environment_id,
            ProjectSourceType::Import,
            $import->id,
            $mode,
        );
    }

    /**
     * The exact binding the starter named, never another folder of its project.
     *
     * @throws ProjectLocationRefused
     */
    private function bindingWorkspace(string $sourceId, WorkspaceMode $mode, callable $admits): ProjectWorkspace
    {
        $binding = ProjectBinding::findStartLocation($sourceId)->getOrThrow(ProjectLocationRefused::inaccessible());

        if (! $admits($binding->project_id)) {
            throw ProjectLocationRefused::inaccessible();
        }

        self::bindingRefusal($binding)->forAll(
            fn (LocationRefusal $refusal) => throw ProjectLocationRefused::because($refusal),
        );

        if ($mode === WorkspaceMode::Worktree) {
            throw ProjectLocationRefused::because(LocationRefusal::GitUnproved);
        }

        return $binding->workspace($mode);
    }

    /**
     * The installation's own environment as a start location, when the viewer may use the journal's own project.
     *
     * @return Option<ProjectLocationData>
     */
    private function installationLocation(): Option
    {
        return $this->installationEnvironment($this->canUseProject(...))->map(function (Environment $environment) {
            $refusal = $this->arrangement->installationRefusal();
            $worktreeRefusal = $this->installationWorktreeRefusal();
            $hasWorktree = $worktreeRefusal->isEmpty();

            return new ProjectLocationData(
                ProjectSourceType::Installation,
                $environment->id,
                Project::findForId($environment->project_id)->label,
                $environment->label,
                self::INSTALLATION_MACHINE,
                $refusal->isEmpty(),
                $hasWorktree,
                $hasWorktree ? WorkspaceMode::cases() : [WorkspaceMode::Direct],
                $refusal->map(fn (LocationRefusal $reason) => $reason->text())->getOrElse(null),
                $worktreeRefusal->map(fn (LocationRefusal $reason) => $reason->text())->getOrElse(null),
                $this->arrangement->arrangement->isContained() ? null : LocationRefusal::HostOnly->text(),
            );
        });
    }

    /**
     * Why an agent of the journal's own environment cannot work in a worktree of its own: its source is no Git
     * repository with a commit, or no host it runs on proved it keeps an agent to its own worktree.
     *
     * @return Option<LocationRefusal>
     */
    private function installationWorktreeRefusal(): Option
    {
        if (! $this->arrangement->offersInstallationWorktree()) {
            return new Some(LocationRefusal::GitUnproved);
        }

        if (! Host::hasProvedInstallationWorktrees()) {
            return new Some(LocationRefusal::WorktreeUnproved);
        }

        return None::create();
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

    private function importLocation(ProjectImport $import): ProjectLocationData
    {
        $refusal = self::importRefusal($import);
        $hasWorktree = $import->offersWorktreeOnVolumeHost();
        assert($import->environment !== null);

        return new ProjectLocationData(
            ProjectSourceType::Import,
            $import->id,
            $import->label,
            $import->environment->label,
            self::INSTALLATION_MACHINE,
            $refusal === null,
            $hasWorktree,
            $hasWorktree ? WorkspaceMode::cases() : [WorkspaceMode::Direct],
            $refusal?->text(),
            $hasWorktree ? null : LocationRefusal::WorktreeUnproved->text(),
            null,
        );
    }

    private static function importRefusal(ProjectImport $import): LocationRefusal|null
    {
        if ($import->canRunOnVolumeHost()) {
            return null;
        }

        return LocationRefusal::MachineOffline;
    }

    private function bindingLocation(ProjectBinding $binding): ProjectLocationData
    {
        $refusal = self::bindingRefusal($binding);

        return new ProjectLocationData(
            ProjectSourceType::Binding,
            $binding->id,
            $binding->project_label,
            (string) $binding->environment?->label,
            $binding->machine_label,
            $refusal->isEmpty(),
            false,
            [WorkspaceMode::Direct],
            $refusal->map(fn (LocationRefusal $reason) => $reason->text())->getOrElse(null),
            LocationRefusal::GitUnproved->text(),
            $binding->runsContainersAt(CarbonImmutable::now()) ? null : LocationRefusal::TerminalOnly->text(),
        );
    }

    /**
     * Why an agent cannot be started in the binding's folder now: its machine is offline, or the folder is not set up
     * or works in no environment yet.
     *
     * @return Option<LocationRefusal>
     */
    private static function bindingRefusal(ProjectBinding $binding): Option
    {
        if ($binding->isEnvironmentUnassigned()) {
            return new Some(LocationRefusal::FolderPending);
        }

        return match ($binding->readinessAt(CarbonImmutable::now())) {
            BindingReadiness::Ready => None::create(),
            BindingReadiness::Pending => new Some(LocationRefusal::FolderPending),
            BindingReadiness::Offline, BindingReadiness::Revoked => new Some(LocationRefusal::MachineOffline),
        };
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
}
