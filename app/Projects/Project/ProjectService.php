<?php

declare(strict_types=1);

namespace App\Projects\Project;

use App\Agents\Dtos\ProjectAccessEdit;
use App\Agents\Enums\ProjectAccess;
use App\Agents\Models\Agent;
use App\Agents\Models\AgentProjectChange;
use App\Agents\Models\AgentProjectGrant;
use App\Agents\Models\AgentSession;
use App\Projects\Contracts\Work\StackTransaction;
use App\Projects\Dtos\ProjectExport;
use App\Projects\Dtos\ProjectMounts;
use App\Projects\Enums\WorkspaceMode;
use App\Projects\Events\ProjectChangeRequested;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Exceptions\ProjectInUse;
use App\Projects\Exceptions\ProjectLocationRefused;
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
 * The projects sessions work in: the project a start froze is mounted read-only from its verified export, its state
 * goes on the session's stack with the first admitted turn and comes off only once the session's container is
 * confirmed gone, and every session that holds a project is asked before the project changes.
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
                return $mounts;
            }

            foreach ($mounts as $folderMounts) {
                $folder = ProjectFolder::findReadyOfProject($frozen->projectId)
                    ?? throw ProjectFolderRefused::notReady($frozen->projectId);

                $tree = $this->worktrees->checkoutFor($folder, $session->agent_id);
                $tree->assertReady();

                return new Some($folderMounts->inCheckout($tree->relative_path));
            }
        }

        return $mounts;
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
     * Moves the agent to work in a project it holds a grant in: at once without a running session, otherwise as a
     * change that waits for the session to leave and replaces an earlier waiting one; a known request is a replay.
     *
     * @throws ProjectLocationRefused when the agent holds no grant in the project
     */
    public function choose(string $agentId, string $projectId, string $requestId): void
    {
        $agent = Agent::findExisting($agentId);

        $grant = AgentProjectGrant::findOneOfAgentIn($agent->id, $projectId)
            ?? throw ProjectLocationRefused::inaccessible();

        if ($agent->current_grant_id === $grant->id || AgentProjectChange::hasRequest($requestId)) {
            return;
        }

        $session = AgentSession::findLiveOf($agent->id);

        if ($session === null) {
            $agent->assignWorkspace($grant);

            return;
        }

        $earlier = AgentProjectChange::findOpenOf($agent->id);

        if ($earlier !== null) {
            $earlier->replace();
        }

        $edit = ProjectAccessEdit::grant($grant->workspace, $grant->access);
        AgentProjectChange::create($agent, $requestId, $edit, $session);
    }

    /**
     * Applies the changes that waited for the session once it has left: each still matching the agent's grant moves
     * the agent there, and one whose grant changed meanwhile fails and leaves the agent where it is.
     */
    public function applyAfterDeparture(AgentSession $session): void
    {
        foreach (AgentProjectChange::findWaitingFor($session->id) as $change) {
            $grant = AgentProjectGrant::findOneOfAgentIn($change->agent_id, $change->project_id);

            if ($grant === null || ! $change->edit->matches($grant)) {
                $change->fail('grant_changed');

                continue;
            }

            Agent::findWithId($change->agent_id)->forAll(fn (Agent $agent) => $agent->assignWorkspace($grant));
            $change->apply();
        }
    }

    /**
     * Ends every grant of a removed project: an agent that works in it leaves it first, and each change still waiting
     * on it is cancelled, so nothing queued can give the project back.
     */
    public function endGrantsOf(string $projectId): void
    {
        foreach (Agent::findWorkingIn($projectId) as $agent) {
            $agent->leaveWorkspace();
        }

        foreach (AgentProjectChange::findOpenInProject($projectId) as $change) {
            $change->cancel();
        }

        foreach (AgentProjectGrant::findOfProject($projectId) as $grant) {
            $grant->revoke();
        }
    }

    /**
     * Asks every session that holds the project before it changes: each holder's project state answers while the
     * question is dispatched, one that works in it refuses, and a holder that did not answer refuses too.
     *
     * @throws ProjectOccupancyUncertain when a holding session did not answer
     * @throws ProjectInUse when an agent still works in the project
     */
    public function ask(ProjectChangeRequested $request): void
    {
        $expected = $this->holderSessionIds($request->projectId);
        $this->events->dispatch($request);
        $unanswered = array_diff($expected, $request->answeredSessionIds());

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
            ->flatMap(fn (FrozenWorkspace $workspace) => $this->mountsIn($session, $workspace));
    }

    /**
     * The project's mounts as the session's start froze its access: writable only while the folder passed the write
     * check, so a frozen writable grant on a folder that lost it runs read only.
     *
     * @return Option<ProjectMounts>
     */
    private function mountsIn(AgentSession $session, FrozenWorkspace $workspace): Option
    {
        $folder = ProjectFolder::findReadyOfProject($workspace->projectId);

        if ($folder === null) {
            return None::create();
        }

        $frozen = SessionPolicy::resolveAccessOf($session->id, $workspace->projectId);
        $isWritable = $frozen->permitsWrites() && $folder->allows_direct_write;
        $access = $isWritable ? ProjectAccess::Writable : ProjectAccess::ReadOnly;

        return $this->exports->find($folder->export_id)->map(
            fn (ProjectExport $export) => $this->exportMounts($workspace, $export, $access),
        );
    }

    private function exportMounts(FrozenWorkspace $workspace, ProjectExport $export, ProjectAccess $access): ProjectMounts
    {
        $containerFolder = Project::resolveContainerFolderOf($workspace->projectId);

        return new ProjectMounts($workspace->projectId, $export, $containerFolder, $access);
    }

    private function stateOf(AgentSession $session, ProjectMounts $mounts): ProjectState
    {
        $folder = $mounts->workingFolder();
        $assignmentRevision = SessionPolicy::resolveWorkspaceGenerationOf($session->id);

        $start = new ProjectStart(
            $session->target,
            $mounts->projectId,
            $folder,
            $mounts->access,
            $assignmentRevision,
        );

        return $this->states->makeAs(ProjectState::class, $start);
    }
}
