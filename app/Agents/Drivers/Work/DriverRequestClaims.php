<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Work;

use App\Actors\Contracts\AgentTexts;
use App\Agents\Drivers\Enums\DriverOperation;
use App\Agents\Drivers\Enums\RequestProgress;
use App\Hosts\ClaimedRequests;
use App\Models\Agents\AgentRuntime;
use App\Models\Agents\AgentStackRow;
use App\Models\Drivers\DriverRequest;
use App\Models\Sessions\SessionProcess;
use App\Models\Sessions\SessionRequest;
use App\Processes\Enums\RuntimeActivity;
use App\Sessions\StopHolds;
use App\States\PendingWorkSources;
use App\States\StackRestorer;
use App\Support\ActorReference;
use App\Time\Contracts\ServerClock;
use App\Values\AgentText;
use App\Values\ClaimedRequest;
use App\Values\StackTarget;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * Hands out the pending requests of the runtimes given in turn per runtime; a session's stop waits until its subagents
 * are proven stopped. A turn request of an idle session with no pending work anywhere is settled as NoWork here and never
 * handed out, so no turn starts for nothing.
 */
final readonly class DriverRequestClaims
{
    public function __construct(
        private PendingWorkSources $pendingWork,
        private AgentTexts $texts,
        private ServerClock $clock,
        private StackRestorer $restorer,
        private StopHolds $stopHolds,
    ) {}

    /**
     * Every waiting stop, interrupt and recording of the runtimes first, then their other requests up to the limit.
     *
     * @param  Collection<string, AgentRuntime>  $runtimes  keyed by id
     */
    public function claimFor(Collection $runtimes, int $limit): ClaimedRequests
    {
        $control = $this->controlOf($runtimes);

        return new ClaimedRequests([...$control, ...$this->workOf($runtimes, $limit - count($control))]);
    }

    /**
     * Only the waiting stops, interrupts and recordings of the runtimes, for a process that runs one turn: the work it
     * was opened for is its own, and the next work waits for the next turn.
     *
     * @param  Collection<string, AgentRuntime>  $runtimes  keyed by id
     */
    public function claimControlFor(Collection $runtimes): ClaimedRequests
    {
        return new ClaimedRequests($this->controlOf($runtimes));
    }

    /**
     * Only the next work of the runtimes, up to the limit, for the journal opening a turn for it.
     *
     * @param  Collection<string, AgentRuntime>  $runtimes  keyed by id
     */
    public function claimWorkFor(Collection $runtimes, int $limit): ClaimedRequests
    {
        return new ClaimedRequests($this->workOf($runtimes, $limit));
    }

    /**
     * @param  Collection<string, AgentRuntime>  $runtimes  keyed by id
     * @return list<ClaimedRequest>
     */
    private function controlOf(Collection $runtimes): array
    {
        $control = DriverRequest::query()
            ->ofAgentRuntimes($runtimes->keys()->all())
            ->withProgress(RequestProgress::Accepted)
            ->withAnyOperation(DriverOperation::control())
            ->bySequence()
            ->lockForUpdate()
            ->get();

        $now = $this->clock->now();
        $sessions = $this->sessionsOf($runtimes);
        $starts = SessionProcess::resolveLatestIdsOfSessions($sessions);
        $waitingOnSubagents = AgentRuntime::resolveSessionsWaitingOnSubagents($sessions);
        $claimed = [];

        foreach ($control as $request) {
            $runtime = $runtimes->get($request->agent_runtime_id);

            if ($this->isStopWaitingOnSubagents($request, $runtime, $waitingOnSubagents)) {
                continue;
            }

            $request->stage($now);

            $claimed[] = $request->claimed($runtime, $starts[$runtime->agent_session_id] ?? null, false);
        }

        return $claimed;
    }

    /**
     * @param  Collection<string, AgentRuntime>  $runtimes  keyed by id
     * @return list<ClaimedRequest>
     */
    private function workOf(Collection $runtimes, int $limit): array
    {
        if ($limit < 1) {
            return [];
        }

        $now = $this->clock->now();

        $pending = DriverRequest::query()
            ->ofAgentRuntimes($runtimes->keys()->all())
            ->withProgress(RequestProgress::Accepted)
            ->offerable($now)
            ->behindNoWaitingRequest($now)
            ->excludingControl()
            ->bySequence()
            ->lockForUpdate()
            ->limit($limit * max(1, $runtimes->count()))
            ->get()
            ->groupBy('agent_runtime_id');

        $sessions = $this->sessionsOf($runtimes);
        $held = SessionRequest::resolveSessionsHoldingDeliveries($sessions);
        $stopped = $this->stopHolds->sessionsHeld($sessions);
        $starts = SessionProcess::resolveLatestIdsOfSessions($sessions);
        $claimed = [];
        $bootstrapped = [];

        for ($round = 0; count($claimed) < $limit && $pending->isNotEmpty(); $round++) {
            foreach ($pending as $runtimeId => $requests) {
                $request = $requests->shift();

                if ($request === null) {
                    $pending->forget($runtimeId);

                    continue;
                }

                if ($this->settledWithoutWork($request, $runtimes->get($runtimeId))) {
                    continue;
                }

                $runtime = $runtimes->get($runtimeId);
                $sessionId = $runtime->agent_session_id;

                // A session the journal holds, stopped on its stack or its runtime needing attention, gets no work
                // until its hold is released; the host keeps no hold of its own.
                $isHeld = $runtime->isHeldFromWork() || in_array($sessionId, $stopped, true);

                if ($request->operation->startsWork() && $isHeld) {
                    continue;
                }

                // Until a start's driver proves its conversation, only its bootstrap goes out; the rest waits.
                $isBootstrap = in_array($sessionId, $held, true);

                if ($isBootstrap) {
                    if (! $request->isInitialTurnRequestOf($sessionId)) {
                        continue;
                    }

                    $bootstrapped[] = $sessionId;
                }

                $request->stage($now);
                $claim = $request->claimed($runtime, $starts[$runtime->agent_session_id] ?? null, $isBootstrap);
                $claimed[] = $this->withTurnPrompt($request, $claim, $runtime);

                if (count($claimed) === $limit) {
                    break;
                }
            }
        }

        if ($bootstrapped !== []) {
            $accepted = SessionRequest::findLockedAcceptedOf($bootstrapped);
            $accepted->each(fn (SessionRequest $record) => $record->prepareIdentity());
        }

        return $claimed;
    }

    /**
     * @param  Collection<string, AgentRuntime>  $runtimes
     * @return list<string>
     */
    private function sessionsOf(Collection $runtimes): array
    {
        return array_values(array_map(fn (AgentRuntime $runtime) => $runtime->agent_session_id, $runtimes->all()));
    }

    /**
     * A stop of a session whose subagents are not all proven stopped stays waiting, so the subagents end first.
     *
     * @param  list<string>  $waiting
     */
    private function isStopWaitingOnSubagents(DriverRequest $request, AgentRuntime $runtime, array $waiting): bool
    {
        return $request->operation === DriverOperation::Stop
            && in_array($runtime->agent_session_id, $waiting, true);
    }

    /**
     * A turn request carries what the agent's waiting state asks of it, such as reading an output that ended, as its
     * prompt; with no such state it carries the pending-work prompt, or for a start with no work the ready prompt.
     * After a turn the user stopped, whose request the conversation still holds unfinished, the prompt says so first.
     */
    private function withTurnPrompt(DriverRequest $request, ClaimedRequest $claim, AgentRuntime $runtime): ClaimedRequest
    {
        if ($request->operation !== DriverOperation::RequestTurn) {
            return $claim;
        }

        $prompt = $this->texts->render(
            $this->stackInstruction($runtime)->getOrCall(fn () => $this->idlePromptOf($claim, $runtime)),
        );

        if (DriverRequest::isTurnBeforeStopped($runtime, $claim->sequence)) {
            $prompt = $this->texts->render(AgentText::of('core.drivers.after_stop', ['prompt' => $prompt]));
        }

        return $claim->withMessage($prompt);
    }

    /**
     * The prompt of a turn no waiting state asks for: a start with no work only proves its session and ends, so the
     * agent first works on the user's first message; otherwise it checks its pending work.
     */
    private function idlePromptOf(ClaimedRequest $claim, AgentRuntime $runtime): AgentText
    {
        if ($claim->shouldBootstrap && ! $this->pendingWork->hasWorkFor(ActorReference::of($runtime->session->agent))) {
            return AgentText::of('core.drivers.start_ready');
        }

        return AgentText::of('core.drivers.pending_work');
    }

    private function settledWithoutWork(DriverRequest $request, AgentRuntime $runtime): bool
    {
        if ($request->operation !== DriverOperation::RequestTurn || $runtime->activity !== RuntimeActivity::Idle) {
            return false;
        }

        if ($this->pendingWork->hasWorkFor(ActorReference::of($runtime->session->agent)) || $this->isStackWaitingOnAgent($runtime)) {
            return false;
        }

        $request->settleWithoutWork();

        return true;
    }

    /**
     * What the top live state that waits on the agent asks of it, when one does.
     *
     * @return Option<AgentText>
     */
    private function stackInstruction(AgentRuntime $runtime): Option
    {
        $target = new StackTarget($runtime->session->agent_id, $runtime->agent_session_id);

        return AgentStackRow::findActiveAuthorizedFor($target)
            ->flatMap(fn (AgentStackRow $row) => $this->restorer->restore($row->frames, $row->target)->instruction());
    }

    /**
     * Whether a live state on the session's stack waits on the agent, such as a reading state with unread messages.
     */
    private function isStackWaitingOnAgent(AgentRuntime $runtime): bool
    {
        $target = new StackTarget($runtime->session->agent_id, $runtime->agent_session_id);

        return AgentStackRow::findActiveAuthorizedFor($target)
            ->map(fn (AgentStackRow $row) => $this->restorer->restore($row->frames, $row->target)->isWaitingOnAgent())
            ->getOrElse(false);
    }
}
