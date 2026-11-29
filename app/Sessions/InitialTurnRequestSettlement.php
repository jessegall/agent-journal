<?php

declare(strict_types=1);

namespace App\Sessions;

use App\Agents\Drivers\Commands\NotifyRequestProgress\NotifyRequestProgressCommand;
use App\Agents\Drivers\Enums\HostTurnRefusal;
use App\Models\Agents\AgentRuntime;
use App\Models\Agents\AgentSession;
use App\Models\Drivers\DriverRequest;
use App\Models\Sessions\SessionProcess;
use App\Models\Sessions\SessionRequest;
use App\Sessions\Contracts\StartTransaction;

/**
 * Settles a start the host proved it never started: the start's own request refused in its claimed attempt with no
 * process made, or whose open order was refused once its retries were spent. Anything else, such as a stale report,
 * settles nothing, and the session and its credentials stay as they are.
 */
final readonly class InitialTurnRequestSettlement
{
    public function __construct(
        private StartTransaction $transaction,
        private StartHeartbeats $heartbeats,
    ) {}

    /**
     * The turn request key of a start's initial turn request, which the start gives it.
     */
    public static function keyOf(string $sessionId): string
    {
        return 'start-'.$sessionId;
    }

    public function settle(DriverRequest $starting, AgentRuntime $runtime, NotifyRequestProgressCommand $report): void
    {
        $sessionId = $runtime->agent_session_id;
        $binding = $report->binding;

        $isProvedUnstarted = $starting->isStartingRequestOf($sessionId)
            && $report->hasCreatedNoProcess
            && $report->attempt === $starting->attempt_version
            && $binding?->sessionId === $sessionId
            && $binding->processGeneration === $runtime->process_generation;

        if (! $isProvedUnstarted) {
            return;
        }

        $this->refuseStart($sessionId, $binding->sessionProcessId, $report->refusal ?? HostTurnRefusal::Unknown);
    }

    /**
     * Settles the start whose own request opened a process the host refused, or let expire unclaimed, once its
     * retries are spent: the order never ran, so the start never started; the refusal is its evidence.
     */
    public function settleRefusedOpen(DriverRequest $starting, AgentRuntime $runtime, HostTurnRefusal $refusal): void
    {
        $sessionId = $runtime->agent_session_id;

        if (! $starting->isStartingRequestOf($sessionId)) {
            return;
        }

        $start = SessionProcess::findLockedCurrentOf($sessionId);

        if ($start !== null) {
            $this->refuseStart($sessionId, $start->id, $refusal);
        }
    }

    /**
     * Refuses the session's current start when it is the one named, with the host's reason, and marks the session
     * exited; a newer start is left as it is.
     */
    private function refuseStart(string $sessionId, string $startId, HostTurnRefusal $refusal): void
    {
        $this->transaction->runForSession($sessionId, function () use ($sessionId, $startId, $refusal): void {
            $start = SessionProcess::findLockedCurrentOf($sessionId);

            if ($start === null || $start->id !== $startId) {
                return;
            }

            $reason = $refusal->startReason();
            $session = AgentSession::query()->findOrFail($sessionId);
            $start->refuse($reason->explanation());

            SessionRequest::query()
                ->underRequest($session->start_request_id)
                ->lockForUpdate()
                ->limit(1)
                ->get()
                ->each(fn (SessionRequest $record) => $record->refuseFor($reason));

            $this->heartbeats->markExited($session, "the host never started it ({$reason->value})");
        });
    }
}
