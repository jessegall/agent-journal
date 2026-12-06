<?php

declare(strict_types=1);

namespace App\Projects\Project;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Projects\Dtos\ProjectMountConfiguration;
use App\Projects\Dtos\ProjectWorkspace;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Events\ProjectRemovalRequested;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Exceptions\ProjectInUse;
use App\Projects\Exceptions\ProjectOccupancyUncertain;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectFolder;
use App\Resolvers\Agents\AgentProjectResolver;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Projects\ProjectFolderResolver;
use App\Resolvers\Projects\ProjectResolver;
use App\Resolvers\Sessions\SessionProjectResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Sessions\Models\SessionProject;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * The projects sessions work in: each project a session opened with is mounted from its verified export, writable when
 * its folder passed the write check; its state goes on the session's stack with the first admitted turn and comes off
 * only once the container is confirmed gone, and every session that holds a project is asked before it is removed.
 */
final readonly class ProjectService
{
    public function __construct(
        private ProjectExportCatalogue $exports,
        private Dispatcher $events,
        private ProjectWorktreeService $worktrees,
        private ProjectFolderService $folders,
        #[Resolver]
        private SessionProjectResolver $sessionProjectResolver,
        #[Resolver]
        private ProjectFolderResolver $projectFolderResolver,
        #[Resolver]
        private AgentProjectResolver $agentProjectResolver,
        #[Resolver]
        private SessionTurnResolver $sessionTurnResolver,
        #[Resolver]
        private AgentResolver $agentResolver,
        #[Resolver]
        private ProjectResolver $projectResolver,
    ) {}

    /**
     * The mounts a start of the session's container gets, the project it starts in first: every project the session
     * works in, from its verified export, the folder itself or the agent's worktree of it (made by the manager when it
     * is not ready yet); none for a session in scratch.
     *
     * @return list<ProjectMountConfiguration>
     *
     * @throws ProjectFolderRefused naming a project whose folder is not ready, or whose worktree cannot be made
     */
    public function mountsOf(AgentSession $session): array
    {
        $records = array_values($this->sessionProjectResolver->ofSession($session->id)->many()->resolve()->all());

        return array_map(fn (SessionProject $record) => $this->mountsOfRecord($session, $record), $records);
    }

    /**
     * @throws ProjectFolderRefused when the folder is not ready, its repository cannot be read or its worktree made
     */
    private function mountsOfRecord(AgentSession $session, SessionProject $record): ProjectMountConfiguration
    {
        $refusal = ProjectFolderRefused::notReady($record->project_id);
        $folder = $this->projectFolderResolver->readyOfProject($record->project_id)->optional()->resolve()->getOrThrow($refusal);

        // The start is recorded from the folder first, so a checkout is made at that commit even when the folder moved
        // on since.
        $this->recordGitStartOf($record, $folder);
        $mounts = $this->folderMountsOf($record, $folder);

        if ($record->mode !== WorkspaceMode::Worktree) {
            return $mounts;
        }

        $startCommit = $record->start_commit ?? throw ProjectFolderRefused::noStartCommit($record->project_id);
        $tree = $this->worktrees->checkoutFor($folder, $session->agent_id, $startCommit);
        $tree->assertReady();

        return $mounts->inCheckout($tree->relative_path);
    }

    /**
     * Records, at the session's first run in the project, the Git commit and branch of its folder; an unreadable
     * repository refuses the start, and a project whose start is recorded keeps it.
     *
     * @throws ProjectFolderRefused when the repository cannot be read
     */
    private function recordGitStartOf(SessionProject $record, ProjectFolder $folder): void
    {
        if ($record->hasRecordedGitStart()) {
            return;
        }

        $observed = $this->folders->observeGit($folder, '');

        if ($observed->diagnostic !== null) {
            throw ProjectFolderRefused::gitUnreadable($observed->diagnostic);
        }

        $record->recordGitStart($observed);
    }

    /**
     * Puts each project's state on the session's stack with its first admitted turn; a later turn finds them there.
     */
    public function admit(AgentSession $session): void
    {
        foreach (array_values($this->sessionProjectResolver->ofSession($session->id)->many()->resolve()->all()) as $record) {
            $record->admit($this->containerFolderOf($record->project_id));
        }
    }

    /**
     * The session's projects, keyed by project id.
     *
     * @return array<string, SessionProject>
     */
    private function sessionProjectsByProject(AgentSession $session): array
    {
        $records = $this->sessionProjectResolver->ofSession($session->id)->many()->resolve();

        return $records->keyBy('project_id')->all();
    }

    /**
     * The session follows its agent's projects after they changed: a project it lacks is added, one it keeps takes its
     * new mode, and one the agent left is taken off; a session that already took its projects takes the new ones too.
     *
     * @throws ProjectFolderRefused naming the first project whose folder is not ready
     */
    public function reconcile(AgentSession $session): void
    {
        $workspaces = $this->agentProjectResolver->desiredWorkspacesOf($session->agent_id)->resolve();
        $records = $this->sessionProjectsByProject($session);
        $hasTaken = $this->sessionTurnResolver->hasTurnsOf($session->id)->resolve();

        foreach ($workspaces as $index => $workspace) {
            $record = $this->followedRecord($session, $records[$workspace->projectId] ?? null, $workspace, $index === 0);
            unset($records[$workspace->projectId]);

            if ($hasTaken) {
                $record->admit($this->containerFolderOf($record->project_id));
            }
        }

        foreach ($records as $record) {
            $record->leave();
        }
    }

    /**
     * Takes each project's state off a session whose container is confirmed gone, while the session still runs.
     */
    public function release(AgentSession $session): void
    {
        // A session that never had a turn admitted never took its projects.
        if (! $this->sessionTurnResolver->hasTurnsOf($session->id)->resolve()) {
            return;
        }

        foreach (array_values($this->sessionProjectResolver->ofSession($session->id)->many()->resolve()->all()) as $record) {
            $record->release();
        }
    }

    /**
     * Asks every session that holds the project before it changes: each holder's project state answers while the
     * question is dispatched, one that works in it refuses, and a holder that did not answer refuses too.
     *
     * @throws ProjectOccupancyUncertain when a holding session did not answer
     * @throws ProjectInUse when an agent still works in the project
     */
    public function request(ProjectRemovalRequested $request): void
    {
        $expected = $this->holderSessionIds($request->projectId);
        $this->events->dispatch($request);
        $unanswered = array_diff($expected, $request->repliedSessionIds());

        if ($unanswered !== []) {
            throw ProjectOccupancyUncertain::forProject($request->projectId);
        }

        $blocking = $request->blockingAgentIds();

        if ($blocking !== []) {
            throw ProjectInUse::forAgents($request->projectId, $this->agentResolver->namesOf($blocking)->resolve());
        }
    }

    /**
     * The sessions that must answer before the project changes: every session admitted to a turn in it that still
     * runs and was not asked to leave, idle ones too.
     *
     * @return list<string>
     */
    public function holderSessionIds(string $projectId): array
    {
        $holders = $this->sessionProjectResolver->holderSessionIds($projectId)->resolve();

        $admitted = $this->sessionTurnResolver->admittedLiveSessionIds()->resolve();
        $activeHolders = array_intersect($admitted, $holders);

        return array_values($activeHolders);
    }

    /**
     * The project's mounts from its verified export, writable only while the folder passed the write check.
     *
     * @throws ProjectFolderRefused when the installation no longer exports the folder
     */
    private function folderMountsOf(SessionProject $record, ProjectFolder $folder): ProjectMountConfiguration
    {
        $missing = ProjectFolderRefused::unknownExport($folder->export_id);
        $export = $this->exports->find($folder->export_id)->getOrThrow($missing);
        $containerFolder = $this->projectResolver->oneById($record->project_id)->resolve()->container_folder;

        return new ProjectMountConfiguration(
            $record->project_id,
            $export,
            $containerFolder,
            $folder->allows_direct_write,
            folderGeneration: $folder->generation,
        );
    }

    private function followedRecord(
        AgentSession $session,
        SessionProject|null $record,
        ProjectWorkspace $workspace,
        bool $isMain,
    ): SessionProject {
        if ($record === null) {
            return SessionProject::create($session, $workspace, $isMain);
        }

        $containerFolder = $this->containerFolderOf($record->project_id);
        $record->changeTo($workspace, $isMain, $session->agent_id, $containerFolder);

        return $record;
    }

    private function containerFolderOf(string $projectId): string
    {
        return $this->projectResolver->oneById($projectId)->resolve()->container_folder;
    }
}
