<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Commands\CancelSessionStart\CancelSessionStartCommand;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Enums\AgentProjectOutcome;
use App\Agents\Enums\ProjectAccessSetting;
use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Agents\Values\AgentProjectReceipt;
use App\Agents\Values\ProjectAccessEdit;
use App\Assignments\AssignmentRelease;
use App\Assignments\Enums\AssignmentReason;
use App\Bus\Answers\AnswerFrames;
use App\Bus\Contracts\RequestKey;
use App\Events\Assignments\AssignmentsChanged;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectChange;
use App\Models\Agents\AgentProjectGrant;
use App\Models\Agents\AgentRuntime;
use App\Models\Agents\AgentSession;
use App\Models\Drivers\DriverSwitch;
use App\Models\Hosts\HostProcess;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\CurrentProject;
use App\Sessions\AgentSessions;
use App\Sessions\SessionTokens;
use App\Support\ActorReference;
use App\Support\Lifecycle\AgentLocks;
use App\Values\ProjectOwner;
use Generator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

/**
 * Saves the owner's access of an agent to one project under agent-change, the exclusive agent row, active session
 * rows, then change and grant rows; the agent's other projects stay as they are. Retirement starts at the agent row.
 * Session endings commit before the waiting edits are applied.
 */
final readonly class AgentProjectService
{
    public function __construct(
        private AgentSessions $sessions,
        private AgentLocks $agents,
        private SessionTokens $credentials,
        private ProjectDirectory $places,
        private AssignmentRelease $assignments,
        private AnswerFrames $answers,
        private CurrentProject $selection,
        private RequestKey $keys,
    ) {}

    /**
     * An edit that takes access away from a running session stops it; one that adds access waits for it to end.
     *
     * @return Generator<int, StopAgentCommand|CancelSessionStartCommand, mixed, AgentProjectReceipt>
     */
    public function setAccess(
        string $agentId,
        ProjectAccessEdit $edit,
        int $seenRevision,
        ActorReference $caller,
    ): Generator {
        $this->sessions->holdChangeLock($agentId);
        $agent = $this->agents->lockExclusive($agentId);
        $active = AgentSession::query()->runningFor($agent->id)->oldestFirst()->lockForUpdate()->get();

        if ($agent->isRetired()) {
            throw AgentProjectChangeRefused::retired($agent->name);
        }

        $agent->assertRevisionSeen($seenRevision);

        if (DriverSwitch::findOpenOf($agent->id) !== null) {
            throw AgentProjectChangeRefused::switching($agent->name);
        }

        $this->assertContained($agent, $active);
        $grant = AgentProjectGrant::findOneOfAgentIn($agent->id, $edit->projectId);
        $waiting = AgentProjectChange::findLockedOpenOfAgentIn($agent->id, $edit->projectId);
        $failed = AgentProjectChange::hasFailedLatestOfAgentIn($agent->id, $edit->projectId);
        $isWaitingAlready = $waiting !== null && $waiting->edit->equals($edit);

        if ($isWaitingAlready || ($waiting === null && ! $failed && $edit->matches($grant))) {
            throw AgentProjectChangeRefused::unchanged($agent->name);
        }

        $agent->reviseProjectAccess();
        $effective = ProjectAccessSetting::ofGrant($grant);

        if ($edit->matches($grant)) {
            $this->cancelWaiting($agent, $edit, $waiting);

            return $this->receipt($agent, $edit, $effective, AgentProjectOutcome::Cancelled, false);
        }

        if ($edit->workspace !== null) {
            $this->places->assertUsable($edit->workspace);
        }

        $waiting?->replace();
        $change = AgentProjectChange::create($agent, $this->requestId(), $edit, $active->last());

        if ($active->isEmpty()) {
            $this->apply($agent, $change, $caller);

            return $this->receipt($agent, $edit, $edit->setting, AgentProjectOutcome::Applied, false);
        }

        if (! $edit->reduces($grant)) {
            return $this->receipt($agent, $edit, $effective, AgentProjectOutcome::Pending, false);
        }

        $ended = false;

        foreach ($active as $session) {
            $endedHere = yield from $this->endSession($session);
            $ended = $ended || $endedHere;
        }

        if (AgentSession::query()->runningFor($agent->id)->exists()) {
            return $this->receipt($agent, $edit, $effective, AgentProjectOutcome::Stopping, $ended);
        }

        $this->apply($agent, $change, $caller);

        return $this->receipt($agent, $edit, $edit->setting, AgentProjectOutcome::Applied, $ended);
    }

    /**
     * Applies a locked waiting edit to the agent's grant under the change and agent locks. Only taking away the
     * project the agent works in looks at what it holds there.
     */
    public function apply(Agent $agent, AgentProjectChange $change, ActorReference $caller): void
    {
        if (! $change->isPending()) {
            return;
        }

        $edit = $change->edit;

        if ($edit->workspace === null) {
            $this->remove($agent, $edit->projectId, $caller);
        } else {
            $this->places->assertUsable($edit->workspace);
            AgentCreation::grant($agent, $edit->workspace, $edit->setting->grantedAccess());
        }

        $change->markApplied();
        $this->selection->forgetAgentProject($agent->id);
    }

    /**
     * Takes back the waiting edit, or the failed one when none waits, as the owner set the project back to the
     * access the agent holds.
     */
    private function cancelWaiting(Agent $agent, ProjectAccessEdit $edit, AgentProjectChange|null $waiting): void
    {
        if ($waiting !== null) {
            $waiting->cancel();

            return;
        }

        AgentProjectChange::create($agent, $this->requestId(), $edit, null)->cancel();
    }

    private function remove(Agent $agent, string $projectId, ActorReference $caller): void
    {
        $grant = AgentProjectGrant::findOneOfAgentIn($agent->id, $projectId);

        if ($grant === null) {
            return;
        }

        if ($agent->current_grant_id !== $grant->id) {
            $grant->revoke();

            return;
        }

        // An unsupported holding refuses the release before anything is deleted or the agent's revision changes.
        $released = $this->assignments->releaseUnjoinable($agent->assigneeIdentity(), ProjectOwner::global());
        $agent->unassignProject();

        if ($released->hasChanges()) {
            $this->answers->afterCommit(
                AssignmentsChanged::forChange($caller, AssignmentReason::ProjectChanged, $released),
            );
        }
    }

    /**
     * Refuses an agent whose running session works in a terminal on its host: it has the host's own permissions.
     *
     * @param  Collection<int, AgentSession>  $active
     */
    private function assertContained(Agent $agent, Collection $active): void
    {
        foreach ($active as $session) {
            $runtime = AgentRuntime::findForSession($session->id);

            if ($runtime !== null && ! $runtime->runsContained()) {
                throw AgentProjectChangeRefused::terminal($agent->name);
            }
        }
    }

    private function receipt(
        Agent $agent,
        ProjectAccessEdit $edit,
        ProjectAccessSetting $effective,
        AgentProjectOutcome $outcome,
        bool $hasEndedSession,
    ): AgentProjectReceipt {
        return new AgentProjectReceipt(
            $agent->id,
            $edit->projectId,
            $edit->setting,
            $effective,
            $outcome,
            $hasEndedSession,
        );
    }

    private function requestId(): string
    {
        return strtolower((string) Str::ulid());
    }

    /**
     * @return Generator<int, StopAgentCommand|CancelSessionStartCommand, mixed, bool>
     */
    private function endSession(AgentSession $session): Generator
    {
        $runtime = AgentRuntime::findForSession($session->id);

        if ($runtime === null) {
            $this->sessions->end($session);

            if ($session->loadMissing('sessionToken')->sessionToken !== null) {
                $this->credentials->revoke($session);
            }

            return true;
        }

        $key = $this->keys->forPart(
            "stop-{$session->id}",
            fn () => $this->keys->requireFor(StopAgentCommand::class),
        );

        if (! HostProcess::hasLiveOfSession($session->id)) {
            yield new CancelSessionStartCommand($session->agent_id, $session->id, $key);

            $session->refresh();

            return $session->hasConfirmedExit();
        }

        yield new StopAgentCommand($session->agent_id, $session->id, $key, $runtime->process_generation);

        return false;
    }
}
