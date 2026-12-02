<?php

declare(strict_types=1);

namespace App\Projects;

use App\Agents\Enums\ProjectAccess;
use App\Contracts\Work\StackTransaction;
use App\Events\Connections\ProjectChangeRequested;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Models\Projects\Project;
use App\Models\Projects\ProjectFolder;
use App\Models\Sessions\SessionPolicy;
use App\Models\Sessions\SessionTurn;
use App\Projects\Exceptions\ProjectInUse;
use App\Projects\Exceptions\ProjectOccupancyUncertain;
use App\Projects\Values\ProjectExport;
use App\Projects\Values\ProjectMounts;
use App\Sessions\Values\FrozenWorkspace;
use App\States\AgentStacks;
use App\States\ProjectState;
use App\States\StartPayloads\ProjectStart;
use App\States\States;
use Illuminate\Contracts\Events\Dispatcher;
use PhpOption\None;
use PhpOption\Option;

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
        private States $states,
        private Dispatcher $events,
    ) {}

    /**
     * The mounts of the project the session's start froze, from its verified export; none for a session without a
     * project, or whose project has no ready exported folder.
     *
     * @return Option<ProjectMounts>
     */
    public function mountsOf(AgentSession $session): Option
    {
        return SessionPolicy::resolveWorkspaceOf($session->id)->flatMap($this->mountsIn(...));
    }

    /**
     * Puts the project's state on the session's stack with its first admitted turn; a later turn finds it there.
     */
    public function admit(AgentSession $session): void
    {
        foreach ($this->mountsOf($session) as $mounts) {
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

        foreach ($this->mountsOf($session) as $mounts) {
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
     * @return Option<ProjectMounts>
     */
    private function mountsIn(FrozenWorkspace $workspace): Option
    {
        $folder = ProjectFolder::findReadyOfProject($workspace->projectId);

        if ($folder === null) {
            return None::create();
        }

        return $this->exports->find($folder->export_id)->map(fn (ProjectExport $export) => new ProjectMounts(
            $workspace->projectId,
            $export,
            Project::resolveContainerFolderOf($workspace->projectId),
            true,
        ));
    }

    private function stateOf(AgentSession $session, ProjectMounts $mounts): ProjectState
    {
        $start = new ProjectStart(
            $session->target,
            $mounts->projectId,
            $mounts->workingFolder(),
            ProjectAccess::ReadOnly,
            SessionPolicy::resolveWorkspaceGenerationOf($session->id),
        );

        return $this->states->makeAs(ProjectState::class, $start);
    }
}
