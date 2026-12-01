<?php

declare(strict_types=1);

namespace App\Agents\Drivers\Commands\NotifyRequestProgress;

use App\Agents\Drivers\Enums\DriverFailure;
use App\Agents\Drivers\Enums\DriverOperation;
use App\Agents\Drivers\Enums\PauseReason;
use App\Agents\Drivers\Enums\RequestOutcome;
use App\Agents\Drivers\Enums\RequestProgress;
use App\Agents\Drivers\Enums\RetriedAction;
use App\Agents\Drivers\Work\RequestRetries;
use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\Events\Sessions\DriverFailed;
use App\Events\Sessions\SessionStateChanged;
use App\Exceptions\HostReportRefused;
use App\Hosts\HostRuntimes;
use App\Models\Agents\AgentRuntime;
use App\Models\Agents\AgentSession;
use App\Models\Drivers\DriverRequest;
use App\Models\Drivers\RuntimeEvent;
use App\Models\Sessions\SessionProcess;
use App\Models\Sessions\SessionRequest;
use App\Navigation\NavigationRoundReports;
use App\Processes\Enums\RuntimeEventType;
use App\Sessions\InitialTurnRequestSettlement;
use App\Sessions\StartIdentity;
use App\Terminals\TerminalGrantReports;
use App\Time\Contracts\ServerClock;
use Carbon\CarbonImmutable;
use Generator;

final readonly class NotifyRequestProgressHandler implements CommandHandler
{
    /**
     * How long a request its host could not start yet waits before it is offered again, such as a prompt the screen
     * did not let in while the driver comes up; this give-back records no retry row and uses no retry, and the requests
     * sent after it wait behind it.
     */
    private const int OFFER_AGAIN_WAIT_MS = 2_000;

    public function __construct(
        private HostRuntimes $runtimes,
        private NavigationRoundReports $navigationReports,
        private InitialTurnRequestSettlement $initialTurnRequests,
        private TerminalGrantReports $terminalGrants,
        private StartIdentity $startIdentity,
        private RequestRetries $retries,
        private ServerClock $clock,
    ) {}

    /**
     * @return Generator<int, AfterCommit, null, void>
     */
    public function handle(NotifyRequestProgressCommand $command): Generator
    {
        $request = DriverRequest::findLockedById($command->requestId);
        $runtime = $this->runtimes->lockedFor($command->hostId, $request->agent_runtime_id);

        // A report belongs to one attempt: an older one's and one of an attempt not made yet are refused alike.
        if ($command->attempt !== $request->attempt_version) {
            throw HostReportRefused::otherAttempt($request->id, $command->attempt, $request->attempt_version);
        }

        if ($command->sequence !== null && $command->binding !== null && RuntimeEvent::create(
            $runtime,
            $command->binding->processGeneration,
            $command->sequence,
            RuntimeEventType::RequestProgress,
            $request->id,
        )->isReplay) {
            return;
        }

        $this->observeModel($command, $request, $runtime);

        $outcome = $command->outcomeOf($request);
        $turnFailure = $command->turnEnd->failure ?? DriverFailure::Unknown;

        // A turn whose driver reported why it failed, such as a refused sign-in, says so as the failure hook would.
        if ($turnFailure !== DriverFailure::Unknown) {
            $session = AgentSession::findById($runtime->agent_session_id);
            $start = SessionProcess::findLatestOfSession($session->id);

            yield new AfterCommit(new DriverFailed(
                $session->agent_id,
                $session->id,
                $runtime->family,
                $turnFailure,
                $start?->accountIdentity,
                $start?->account_generation,
            ));
        }

        match ($command->progressOf($request)) {
            RequestProgress::Applying => $request->beginApplying($command->attempt),
            RequestProgress::Applied => $request->markApplied((string) $command->actualBinding, $outcome),
            RequestProgress::DeliveryUncertain => $request->markUncertain(),
            RequestProgress::Failed => $request->fail($outcome ?? RequestOutcome::Refused),
            RequestProgress::Unavailable => $request->markUnavailable($outcome ?? RequestOutcome::Refused),
            RequestProgress::Staged => $this->answerStaged($request),
            RequestProgress::Accepted,
            RequestProgress::Cancelled => $request->cancel(),
            RequestProgress::Superseded => $request->hold(
                $request->pause_reason,
            ),
        };

        if ($request->operation->isTerminalControl()) {
            $this->terminalGrants->settle($request, $command);
        }

        if ($command->refusal !== null) {
            $request->recordRefusal($command->refusal, $command->hasCreatedNoProcess);
        }

        if ($command->script !== null) {
            $request->recordScriptProgress($command->script);
        }

        if ($command->navigation !== null) {
            $this->navigationReports->apply($request, $command->navigation);
        }

        $failure = $command->refusal?->startReason()->explanation() ?? 'The request did not complete.';

        $isSafeTurnRequest = $request->operation === DriverOperation::RequestTurn
            && $command->hasCreatedNoProcess
            && $command->refusal?->needsAttention() === false;

        if ($isSafeTurnRequest && $this->retries->retryIfSafe($request, RetriedAction::RequestTurn, $failure)) {
            yield new AfterCommit(new SessionStateChanged($runtime->agent_session_id));

            return;
        }

        if (! $isSafeTurnRequest) {
            $this->retries->finishWithoutRetry($request, RequestRetries::outcomeOfRefusal($command->refusal), $failure);
        }

        if ($this->needsAttention($command, $request)) {
            $runtime->pauseFor(PauseReason::NeedsAttention);
        }

        // Only the request that starts the session's process, proved never to have made one, settles its start; any
        // other refused request keeps its own failure and leaves the session as it is.
        if ($request->canRetry()) {
            $this->initialTurnRequests->settle($request, $runtime, $command);
        }

        // A host that could not send its ready report again leaves an unverified start without proof: it stays held,
        // uncertain. A start already verified keeps its proof; the answer only showed the host is there.
        if ($request->operation === DriverOperation::ResendReadiness && $request->progress->isRefused()) {
            SessionRequest::findLockedLatestOf($runtime->agent_session_id)
                ->filter(fn (SessionRequest $start) => $start->readiness->isUnverified())
                ->forAll(fn (SessionRequest $start) => $start->markReadinessUnseen());
        }

        if ($request->isInitialTurnRequestOf($runtime->agent_session_id)) {
            $this->startIdentity->settle($runtime, $command);
        }

        yield new AfterCommit(new SessionStateChanged($runtime->agent_session_id));
    }

    /**
     * The model a turn's own output named is what the runtime runs on now; the turn's own request records it once.
     */
    private function observeModel(
        NotifyRequestProgressCommand $command,
        DriverRequest $request,
        AgentRuntime $runtime,
    ): void {
        if ($command->turnEnd?->model === null || $request->changesASetting()) {
            return;
        }

        $runtime->observeSettings($command->turnEnd->model, null, CarbonImmutable::now());
    }

    /**
     * A setting change staged by the host waits for the next turn, which settles it; any other staged request is one
     * the host could not start, so it is given back to be offered again after a wait.
     */
    private function answerStaged(DriverRequest $request): void
    {
        if ($request->changesASetting()) {
            return;
        }

        $request->releaseUntil($this->clock->now()->addMilliseconds(self::OFFER_AGAIN_WAIT_MS));
    }

    /**
     * The journal's hold from the host's plain facts: a runtime needs someone to look at it when its account is not
     * signed in or its start names no conversation, when a stop could not be proven, or when a key script ended in no
     * outcome the journal knows.
     */
    private function needsAttention(NotifyRequestProgressCommand $command, DriverRequest $request): bool
    {
        $failed = $request->progress === RequestProgress::Failed;

        return $command->refusal?->needsAttention() === true
            || ($failed && $request->operation === DriverOperation::Stop)
            || ($failed && $request->operation === DriverOperation::KeyScript && $command->outcome === null);
    }
}
