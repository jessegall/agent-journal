<?php

declare(strict_types=1);

namespace App\Projects\Project;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Projects\Contracts\Work\StackTransaction;
use App\Projects\Dtos\ProjectMounts;
use App\Projects\Dtos\ProjectWorkspace;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Events\ProjectRemovalRequested;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Exceptions\ProjectInUse;
use App\Projects\Exceptions\ProjectOccupancyUncertain;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectFolder;
use App\Sessions\Models\SessionProject;
use App\Sessions\Models\SessionTurn;
use App\States\AgentStacks;
use App\States\ProjectState;
use App\States\StartPayloads\ProjectStart;
use App\States\StateBuilder;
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
        private AgentStacks $stacks,
        private StackTransaction $transaction,
        private StateBuilder $states,
        private Dispatcher $events,
        private ProjectWorktreeService $worktrees,
        private ProjectFolderService $folders,
    ) {}

    /**
     * The mounts a start of the session's container gets, the project it starts in first: every project the session
     * works in, from its verified export, the folder itself or the agent's worktree of it (made by the manager when it
     * is not ready yet); none for a session in scratch.
     *
     * @return list<ProjectMounts>
     *
     * @throws ProjectFolderRefused naming a project whose folder is not ready, or whose worktree cannot be made
     */
    public function mountsOf(AgentSession $session): array
    {
        $rows = SessionProject::findOfSession($session->id);

        return array_map(fn (SessionProject $row) => $this->mountsOfRow($session, $row), $rows);
    }

    /**
     * @throws ProjectFolderRefused when the folder is not ready, its repository cannot be read or its worktree made
     */
    private function mountsOfRow(AgentSession $session, SessionProject $row): ProjectMounts
    {
        $folder = ProjectFolder::findReadyOfProject($row->project_id)
            ?? throw ProjectFolderRefused::notReady($row->project_id);

        // The start is recorded from the folder first, so a checkout is made at that commit even when the folder moved
        // on since.
        $this->recordGitStartOf($row, $folder);
        $mounts = $this->folderMountsOf($row, $folder);

        if ($row->mode !== WorkspaceMode::Worktree) {
            return $mounts;
        }

        $startCommit = $row->start_commit ?? throw ProjectFolderRefused::noStartCommit($row->project_id);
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
    private function recordGitStartOf(SessionProject $row, ProjectFolder $folder): void
    {
        if ($row->hasRecordedGitStart()) {
            return;
        }

        $observed = $this->folders->observeGit($folder, '');

        if ($observed->diagnostic !== null) {
            throw ProjectFolderRefused::gitUnreadable($observed->diagnostic);
        }

        $row->recordGitStart($observed);
    }

    /**
     * Puts each project's state on the session's stack with its first admitted turn; a later turn finds them there.
     */
    public function admit(AgentSession $session): void
    {
        foreach (SessionProject::findOfSession($session->id) as $row) {
            $this->take($session, $row);
        }
    }

    /**
     * The session follows its agent's projects after they changed: a project it lacks is added, one it keeps takes its
     * new mode, and one the agent left is taken off; a session that already took its projects takes the new ones too.
     *
     * @throws ProjectFolderRefused naming the first project whose folder is not ready
     */
    public function reconcile(AgentSession $session): void
    {
        $workspaces = Agent::resolveDesiredWorkspacesOf($session->agent_id);
        $rows = array_column(SessionProject::findOfSession($session->id), null, 'project_id');
        $hasTaken = SessionTurn::hasTurnsOf($session->id);

        foreach ($workspaces as $index => $workspace) {
            $row = $this->followedRow($session, $rows[$workspace->projectId] ?? null, $workspace, $index === 0);
            unset($rows[$workspace->projectId]);

            if ($hasTaken) {
                $this->take($session, $row);
            }
        }

        foreach ($rows as $row) {
            $state = $this->stateOf($session, $row);
            $this->transaction->run(fn () => $this->stacks->releaseForSession($session->target, $state));
            $row->leave();
        }
    }

    /**
     * Takes each project's state off a session whose container is confirmed gone, while the session still runs.
     */
    public function release(AgentSession $session): void
    {
        // A session that never had a turn admitted never took its projects.
        if (! SessionTurn::hasTurnsOf($session->id)) {
            return;
        }

        foreach (SessionProject::findOfSession($session->id) as $row) {
            $row->release();
            $state = $this->stateOf($session, $row);
            $this->transaction->run(fn () => $this->stacks->releaseForSession($session->target, $state));
        }
    }

    /**
     * Asks every session that holds the project before it changes: each holder's project state answers while the
     * question is dispatched, one that works in it refuses, and a holder that did not answer refuses too.
     *
     * @throws ProjectOccupancyUncertain when a holding session did not answer
     * @throws ProjectInUse when an agent still works in the project
     */
    public function ask(ProjectRemovalRequested $request): void
    {
        $expected = $this->holderSessionIds($request->projectId);
        $this->events->dispatch($request);
        $unanswered = array_diff($expected, $request->repliedSessionIds());

        if ($unanswered !== []) {
            throw ProjectOccupancyUncertain::forProject($request->projectId);
        }

        $blocking = $request->blockingAgentIds();

        if ($blocking !== []) {
            throw ProjectInUse::forAgents($request->projectId, Agent::resolveNamesOf($blocking));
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
        $holders = SessionProject::resolveHolderSessionIds($projectId);

        return array_values(array_intersect(SessionTurn::resolveAdmittedLiveSessionIds(), $holders));
    }

    /**
     * The project's mounts from its verified export, writable only while the folder passed the write check.
     *
     * @throws ProjectFolderRefused when the installation no longer exports the folder
     */
    private function folderMountsOf(SessionProject $row, ProjectFolder $folder): ProjectMounts
    {
        $missing = ProjectFolderRefused::unknownExport($folder->export_id);
        $export = $this->exports->find($folder->export_id)->getOrThrow($missing);
        $containerFolder = Project::resolveContainerFolderOf($row->project_id);

        return new ProjectMounts($row->project_id, $export, $containerFolder, $folder->allows_direct_write);
    }

    private function take(AgentSession $session, SessionProject $row): void
    {
        $row->admit();
        $state = $this->stateOf($session, $row);
        $this->transaction->run(fn () => $this->stacks->pushForSession($session->target, $state));
    }

    private function followedRow(
        AgentSession $session,
        SessionProject|null $row,
        ProjectWorkspace $workspace,
        bool $isMain,
    ): SessionProject {
        if ($row === null) {
            return SessionProject::create($session, $workspace, $isMain);
        }

        $row->changeTo($workspace, $isMain, $session->agent_id);

        return $row;
    }

    private function stateOf(AgentSession $session, SessionProject $row): ProjectState
    {
        $folder = Project::resolveContainerFolderOf($row->project_id);
        $assignmentRevision = Agent::findExisting($session->agent_id)->project_revision;
        $start = new ProjectStart($session->target, $row->project_id, $folder, $assignmentRevision);

        return $this->states->makeAs(ProjectState::class, $start);
    }
}
