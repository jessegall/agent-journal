<?php

declare(strict_types=1);

namespace App\Projects\Project;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Projects\Contracts\Work\StackTransaction;
use App\Projects\Dtos\ProjectExport;
use App\Projects\Dtos\ProjectMounts;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Events\ProjectRemovalRequested;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Exceptions\ProjectInUse;
use App\Projects\Exceptions\ProjectOccupancyUncertain;
use App\Projects\Models\Project;
use App\Projects\Models\ProjectFolder;
use App\Sessions\Data\FrozenWorkspace;
use App\Sessions\Models\SessionPolicy;
use App\Sessions\Models\SessionTurn;
use App\States\AgentStacks;
use App\States\ProjectState;
use App\States\StartPayloads\ProjectStart;
use App\States\StateBuilder;
use Illuminate\Contracts\Events\Dispatcher;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * The projects sessions work in: the project a start froze is mounted from its verified export, writable when the folder
 * passed the write check; its state goes on the session's stack with the first admitted turn and comes off only once
 * the session's container is confirmed gone, and every session that holds a project is asked before it is removed.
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
     * The mounts a start of the session's container gets: the project its start froze, from its verified export, either the
     * folder itself or the agent's linked worktree of it, made by the manager when it is not ready yet; none for a
     * session without a project, or whose project has no ready exported folder.
     *
     * @return Option<ProjectMounts>
     *
     * @throws ProjectFolderRefused when the agent's worktree cannot be made
     */
    public function mountsOf(AgentSession $session): Option
    {
        $workspace = SessionPolicy::resolveWorkspaceOf($session->id);
        $mounts = $this->folderMountsOf($session);

        foreach ($workspace as $frozen) {
            if ($frozen->mode !== WorkspaceMode::Worktree) {
                $this->recordGitStartOf($session, $frozen, '');

                return $mounts;
            }

            foreach ($mounts as $folderMounts) {
                $folder = ProjectFolder::findReadyOfProject($frozen->projectId)
                    ?? throw ProjectFolderRefused::notReady($frozen->projectId);

                // The start is recorded from the folder first, so the checkout is made at that commit even when
                // the folder moved on since.
                $this->recordGitStartOf($session, $frozen, '');
                $startCommit = $session->start_commit ?? throw ProjectFolderRefused::noStartCommit($frozen->projectId);
                $tree = $this->worktrees->checkoutFor($folder, $session->agent_id, $startCommit);
                $tree->assertReady();

                return new Some($folderMounts->inCheckout($tree->relative_path));
            }
        }

        return $mounts;
    }

    /**
     * Records, at the session's first run in a project, the Git commit and branch of its folder or its checkout; an
     * unreadable repository refuses the start, and a session that recorded its start keeps it.
     *
     * @throws ProjectFolderRefused when the repository cannot be read
     */
    private function recordGitStartOf(AgentSession $session, FrozenWorkspace $frozen, string $relativePath): void
    {
        $folder = ProjectFolder::findReadyOfProject($frozen->projectId);

        if ($session->hasRecordedGitStart() || $folder === null) {
            return;
        }

        $observed = $this->folders->observeGit($folder, $relativePath);

        if ($observed->diagnostic !== null) {
            throw ProjectFolderRefused::gitUnreadable($observed->diagnostic);
        }

        $session->recordGitStart($observed);
    }

    /**
     * Puts the project's state on the session's stack with its first admitted turn; a later turn finds it there.
     */
    public function admit(AgentSession $session): void
    {
        foreach ($this->folderMountsOf($session) as $mounts) {
            $state = $this->stateOf($session, $mounts);
            $this->transaction->run(fn () => $this->stacks->pushForSession($session->target, $state));
        }
    }

    /**
     * Takes the project's state off a session whose container is confirmed gone, while the session still runs.
     */
    public function release(AgentSession $session): void
    {
        // A session that never had a turn admitted never took its project.
        if (! SessionTurn::hasTurnsOf($session->id)) {
            return;
        }

        foreach ($this->folderMountsOf($session) as $mounts) {
            $state = $this->stateOf($session, $mounts);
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
        return SessionPolicy::resolveSessionIdsInProject(SessionTurn::resolveAdmittedLiveSessionIds(), $projectId);
    }

    /**
     * The mounts of the folder the session's start froze, without its worktree: what the project state names.
     *
     * @return Option<ProjectMounts>
     */
    private function folderMountsOf(AgentSession $session): Option
    {
        return SessionPolicy::resolveWorkspaceOf($session->id)
            ->flatMap($this->mountsIn(...));
    }

    /**
     * The project's mounts from its verified export, writable only while the folder passed the write check.
     *
     * @return Option<ProjectMounts>
     */
    private function mountsIn(FrozenWorkspace $workspace): Option
    {
        $folder = ProjectFolder::findReadyOfProject($workspace->projectId);

        if ($folder === null) {
            return None::create();
        }

        return $this->exports->find($folder->export_id)->map(
            fn (ProjectExport $export) => $this->exportMounts($workspace, $export, $folder->allows_direct_write),
        );
    }

    private function exportMounts(FrozenWorkspace $workspace, ProjectExport $export, bool $isWritable): ProjectMounts
    {
        $containerFolder = Project::resolveContainerFolderOf($workspace->projectId);

        return new ProjectMounts($workspace->projectId, $export, $containerFolder, $isWritable);
    }

    private function stateOf(AgentSession $session, ProjectMounts $mounts): ProjectState
    {
        $folder = $mounts->workingFolder();
        $assignmentRevision = SessionPolicy::resolveWorkspaceGenerationOf($session->id);

        $start = new ProjectStart(
            $session->target,
            $mounts->projectId,
            $folder,
            $assignmentRevision,
        );

        return $this->states->makeAs(ProjectState::class, $start);
    }
}
