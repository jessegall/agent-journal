<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Commands\CancelSessionStart\CancelSessionStartCommand;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Enums\AgentProjectOutcome;
use App\Agents\Exceptions\AgentProjectChangeRefused;
use App\Agents\Values\AgentProjectReceipt;
use App\Assignments\AssignmentRelease;
use App\Assignments\Enums\AssignmentReason;
use App\Bus\Answers\AnswerFrames;
use App\Bus\Contracts\RequestKey;
use App\Events\Assignments\AssignmentsChanged;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentProjectChange;
use App\Models\Agents\AgentRuntime;
use App\Models\Agents\AgentSession;
use App\Models\Drivers\DriverSwitch;
use App\Models\Hosts\HostProcess;
use App\Projects\Contracts\ProjectDirectory;
use App\Projects\CurrentProject;
use App\Projects\Values\CurrentPlacement;
use App\Projects\Values\NoProject;
use App\Projects\Values\ProjectWorkspace;
use App\Sessions\AgentSessions;
use App\Sessions\SessionTokens;
use App\Support\ActorReference;
use App\Support\Lifecycle\AgentLocks;
use Generator;
use Illuminate\Support\Str;

/**
 * Changes a placement under agent-change, the exclusive agent row, active session rows, then change and assignment
 * rows. Retirement starts at the agent row. Session endings commit before calling the delayed application.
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
     * @return Generator<int, StopAgentCommand|CancelSessionStartCommand, mixed, AgentProjectReceipt>
     */
    public function change(
        string $agentId,
        ProjectWorkspace|NoProject|CurrentPlacement $target,
        int $seenRevision,
        string|null $seenChangeId,
        ActorReference $caller,
    ): Generator {
        $this->sessions->holdChangeLock($agentId);
        $agent = $this->agents->lockExclusive($agentId);
        $active = AgentSession::query()->runningFor($agent->id)->oldestFirst()->lockForUpdate()->get();

        if ($agent->isRetired()) {
            throw AgentProjectChangeRefused::retired($agent->name);
        }

        $agent->assertRevisionSeen($seenRevision);
        $waiting = AgentProjectChange::findLockedOpenOf($agent->id);

        if ($waiting?->id !== $seenChangeId) {
            throw AgentProjectChangeRefused::changedSinceSeen($agent->name);
        }

        if (DriverSwitch::findOpenOf($agent->id) !== null) {
            throw AgentProjectChangeRefused::switching($agent->name);
        }

        if ($target instanceof CurrentPlacement) {
            return $this->cancel($agent, $waiting);
        }

        $chosen = $agent->currentWorkspace()->getOrElse(new NoProject());

        if ($chosen == $target) {
            throw $waiting === null
                ? AgentProjectChangeRefused::unchanged($agent->name)
                : AgentProjectChangeRefused::cancelInstead($agent->name);
        }

        $this->assertUsable($target);
        $waiting?->replace();
        $change = AgentProjectChange::create($agent, strtolower((string) Str::ulid()), $target, $active->last());
        $ended = false;

        foreach ($active as $session) {
            $endedHere = yield from $this->endSession($session);
            $ended = $ended || $endedHere;
        }

        if (AgentSession::query()->runningFor($agent->id)->exists()) {
            return new AgentProjectReceipt($agent->id, $change->target_owner, AgentProjectOutcome::Pending, $ended);
        }

        $this->apply($agent, $change, $caller);

        return new AgentProjectReceipt($agent->id, $change->target_owner, AgentProjectOutcome::Applied, $ended);
    }

    /**
     * Applies a locked pending record under the change and agent locks.
     */
    public function apply(Agent $agent, AgentProjectChange $change, ActorReference $caller): void
    {
        if (! $change->isPending()) {
            return;
        }

        $target = $change->targetWorkspace();
        $this->assertUsable($target);

        // An unsupported holding refuses the release before anything is deleted or the agent's revision changes.
        $released = $this->assignments->releaseUnjoinable($agent->assigneeIdentity(), $change->target_owner);

        if ($target instanceof ProjectWorkspace) {
            AgentCreation::assign($agent, $target);
        } else {
            $agent->unassignProject();
        }

        if ($released->hasChanges()) {
            $this->answers->afterCommit(
                AssignmentsChanged::forChange($caller, AssignmentReason::ProjectChanged, $released),
            );
        }

        $change->markApplied();
        $this->selection->forgetAgentProject($agent->id);
    }

    private function assertUsable(ProjectWorkspace|NoProject $workspace): void
    {
        if ($workspace instanceof ProjectWorkspace) {
            $this->places->assertUsable($workspace);
        }
    }

    private function cancel(Agent $agent, AgentProjectChange|null $waiting): AgentProjectReceipt
    {
        if ($waiting === null) {
            throw AgentProjectChangeRefused::changedSinceSeen($agent->name);
        }

        $waiting->cancel();

        return new AgentProjectReceipt(
            $agent->id,
            $agent->projectOwner(),
            AgentProjectOutcome::Cancelled,
            false,
            $waiting->target_owner,
        );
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

            return $session->hasEnded();
        }

        yield new StopAgentCommand($session->agent_id, $session->id, $key, $runtime->process_generation);

        return false;
    }
}
