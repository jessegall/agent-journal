<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Agents\Drivers\Enums\DriverOperation;
use App\Agents\Drivers\Enums\RequestProgress;
use App\Agents\Drivers\Enums\RetriedAction;
use App\Agents\Drivers\Enums\RetryOutcome;
use App\Hosts\Enums\HostProcessStatus;
use App\Models\Agents\AgentRuntime;
use App\Models\Agents\AgentSession;
use App\Models\Drivers\DriverRequest;
use App\Models\Drivers\RetryAttempt;
use App\Models\Hosts\HostProcess;
use App\Models\Sessions\SessionProcess;
use App\Values\RetrySchedule;
use App\Values\ShownShellLine;
use Carbon\CarbonImmutable;
use Closure;
use Domain\Chat\Data\AgentLogData;
use Domain\Chat\Data\AgentLogLineData;
use Domain\Chat\Data\AgentLogStartData;
use Domain\Chat\Enums\AgentLogLineType;

/**
 * An agent's technical log from the journal's own records: each newest session as one start, with its refusals, its
 * processes and how they ended, its turn requests and turns, in plain words, never an id, a server path or a request number.
 */
final readonly class AgentStartLog
{
    /**
     * The most starts the log reads.
     */
    public const int START_LIMIT = 10;

    /**
     * The most lines of one kind a start reads.
     */
    private const int LINE_LIMIT = 50;

    /**
     * The technical details: every start with every row of its retries, read by the panel's loader only while the
     * panel is open.
     */
    public function of(string $agentId): AgentLogData
    {
        $sessions = AgentSession::query()->ofAgent($agentId)->newestCreatedFirst()->limit(self::START_LIMIT)->get();

        return AgentLogData::from([
            'agentId' => $agentId,
            'starts' => array_values($sessions->map(
                fn (AgentSession $session) => $this->startOf($session, $this->retryRowLinesOf(...)),
            )->all()),
        ]);
    }

    /**
     * The lines of the agent's newest start, oldest first, as the chat shows them around the agent's turns: one line
     * per retry series, never the rows of the technical details.
     *
     * @return list<AgentLogLineData>
     */
    public function newestStartLines(string $agentId): array
    {
        $session = AgentSession::query()->ofAgent($agentId)->newestCreatedFirst()->first();

        if ($session === null) {
            return [];
        }

        return array_reverse($this->startOf($session, $this->seriesLinesOf(...))->lines);
    }

    /**
     * @param  Closure(list<RetryAttempt>): list<AgentLogLineData>  $retryLines  the retries as the view shows them:
     *                                                                           one line per series in the chat, every row in the technical details
     */
    private function startOf(AgentSession $session, Closure $retryLines): AgentLogStartData
    {
        $starts = array_values(SessionProcess::query()
            ->supervised()
            ->ofSessions([$session->id])
            ->limit(self::LINE_LIMIT)
            ->get()
            ->all());

        $requests = DriverRequest::query()
            ->ofAgentRuntimes(AgentRuntime::query()->ofSessions([$session->id])->runtimeIds())
            ->withAnyOperation([DriverOperation::RequestTurn, DriverOperation::Deliver, DriverOperation::Interrupt])
            ->newestCreatedFirst()
            ->limit(self::LINE_LIMIT)
            ->get();

        // The retries of the requests shown, whatever their age, and the runtime's own continuations and reports.
        $attempts = [
            ...RetryAttempt::findOfRequests($requests, self::LINE_LIMIT * RetrySchedule::RETRY_LIMIT),
            ...RetryAttempt::query()
                ->ofSession($session->id)
                ->ofActions([RetriedAction::Continue, RetriedAction::WorkerReport])
                ->newestRecordedFirst()
                ->limit(self::LINE_LIMIT)
                ->get()
                ->all(),
        ];

        $lines = [
            ...$this->startLinesOf($starts, $this->runsOn($session)),
            ...$this->processLinesOf(array_map(fn (SessionProcess $start) => $start->id, $starts), $attempts),
            ...$this->requestLinesOf(array_values($requests->all()), $attempts),
            ...$retryLines($attempts),
        ];

        if ($session->hasEnded()) {
            $lines[] = $this->line(
                $session->id.'-ended',
                $session->ended_at,
                AgentLogLineType::StartEnded,
                (string) $session->end_evidence,
            );
        }

        usort($lines, fn (AgentLogLineData $first, AgentLogLineData $second) => strcmp($second->at, $first->at));
        $hasFailed = array_any($starts, fn (SessionProcess $start) => $start->isRefused());

        return AgentLogStartData::from([
            'sessionId' => $session->id,
            'startedAt' => $this->timeOf($session->created_at),
            'outcome' => $this->outcomeOf($session, $hasFailed),
            'hasFailed' => $hasFailed,
            'lines' => $lines,
        ]);
    }

    private function outcomeOf(AgentSession $session, bool $hasFailed): string
    {
        if ($hasFailed) {
            return 'Failed';
        }

        if ($session->hasEnded()) {
            return 'Ended at '.$session->ended_at?->format('H:i');
        }

        return 'Started';
    }

    /**
     * What the session runs on in words, such as Claude Code · opus.
     */
    private function runsOn(AgentSession $session): string
    {
        return implode(' · ', array_filter([$session->driver_label, $session->model]));
    }

    /**
     * @param  list<SessionProcess>  $starts
     * @return list<AgentLogLineData>
     */
    private function startLinesOf(array $starts, string $runsOn): array
    {
        $lines = [];

        foreach ($starts as $start) {
            $lines[] = $this->line(
                $start->id.'-asked',
                $start->created_at,
                AgentLogLineType::StartAsked,
                $runsOn,
            );

            if ($start->isRefused()) {
                $lines[] = $this->failure(
                    $start->id.'-refused',
                    $start->ended_at ?? $start->updated_at,
                    AgentLogLineType::StartRefused,
                    (string) $start->refusal,
                    "{$runsOn} · account {$start->account_type}",
                );
            }
        }

        return $lines;
    }

    /**
     * @param  list<string>  $ids
     * @param  list<RetryAttempt>  $attempts
     * @return list<AgentLogLineData>
     */
    private function processLinesOf(array $ids, array $attempts): array
    {
        $retrying = array_map(
            fn (RetryAttempt $attempt) => $attempt->host_process_id,
            array_filter($attempts, fn (RetryAttempt $attempt) => $attempt->outcome === null),
        );

        $lines = [];

        foreach (HostProcess::query()->ofStarts($ids)->limit(self::LINE_LIMIT)->get() as $process) {
            $detail = ucfirst($process->purpose->label()).$this->tookOf($process->created_at, $process->started_at);

            $lines[] = $this->line(
                $process->id.'-started',
                $process->started_at ?? $process->created_at,
                AgentLogLineType::ProcessStarted,
                $detail,
            );

            if (! in_array($process->status, [HostProcessStatus::Exited, HostProcessStatus::Lost], true)) {
                continue;
            }

            // A process lost by a refused open whose request waits for its retry is no failure yet.
            if ($process->isLost() && in_array($process->id, $retrying, true)) {
                $lines[] = $this->line(
                    $process->id.'-retrying',
                    $process->ended_at,
                    AgentLogLineType::Retrying,
                    'Open order expired · retrying',
                );

                continue;
            }

            $lines[] = $process->exit_code === 0
                ? $this->line($process->id.'-ended', $process->ended_at, AgentLogLineType::ProcessEnded, $detail)
                : $this->failure(
                    $process->id.'-failed',
                    $process->ended_at,
                    AgentLogLineType::ProcessFailed,
                    "The {$process->purpose->label()} {$this->endedOf($process)}",
                    implode(' · ', array_filter([
                        "exit status {$process->exit_code}",
                        $process->exit_signal === null ? null : "signal {$process->exit_signal}",
                        $process->exit_evidence,
                    ])),
                );
        }

        return $lines;
    }

    /**
     * The requests' own lines: a failure that waits for its retry, or whose series gave up, shows the series' line
     * instead.
     *
     * @param  list<DriverRequest>  $requests
     * @param  list<RetryAttempt>  $attempts
     * @return list<AgentLogLineData>
     */
    private function requestLinesOf(array $requests, array $attempts): array
    {
        $lines = [];

        foreach ($requests as $request) {
            if ($request->operation === DriverOperation::Interrupt) {
                $lines[] = $this->line(
                    $request->id,
                    $request->created_at,
                    AgentLogLineType::TurnInterrupted,
                    'Stop was pressed.',
                );

                continue;
            }

            $isTurnRequest = $request->operation === DriverOperation::RequestTurn;
            $failed = in_array($request->progress, [RequestProgress::Failed, RequestProgress::Unavailable], true);

            if ($failed) {
                if ($this->isFailureShownBySeries($request, $attempts)) {
                    continue;
                }

                $lines[] = $this->failure(
                    $request->id,
                    $request->updated_at,
                    $isTurnRequest ? AgentLogLineType::TurnRequestFailed : AgentLogLineType::TurnFailed,
                    $request->refusal_reason?->startReason()->explanation()
                        ?? $request->outcome?->explanation()
                        ?? ($isTurnRequest ? 'The agent did not answer its turn request.' : 'The turn did not go through.'),
                    implode(' · ', array_filter([
                        $request->operation->value,
                        $request->progress->value,
                        $request->outcome?->value,
                    ])),
                );

                continue;
            }

            if ($request->progress === RequestProgress::Applied) {
                $lines[] = $isTurnRequest
                    ? $this->line(
                        $request->id,
                        $request->updated_at,
                        AgentLogLineType::TurnRequested,
                        'answered'.$this->tookOf($request->created_at, $request->updated_at, ' in '),
                    )
                    : $this->line(
                        $request->id,
                        $request->updated_at,
                        AgentLogLineType::TurnOpened,
                        'your message went in',
                    );
            }
        }

        return $lines;
    }

    /**
     * Whether the request's failure is told by its retry series instead: its current version waits for a retry, or
     * its series gave up.
     *
     * @param  list<RetryAttempt>  $attempts
     */
    private function isFailureShownBySeries(DriverRequest $request, array $attempts): bool
    {
        return array_any($attempts, fn (RetryAttempt $attempt) => $attempt->driver_request_id === $request->id && (
            $attempt->outcome === RetryOutcome::Abandoned
            || ($attempt->outcome === null && $attempt->attempt_version === $request->attempt_version)
        ));
    }

    /**
     * The chat's retry lines: one per series, its newest row replacing the ones before it. A turn request or turn open shows
     * while it waits, counting down, and when it succeeds; any series shows one red line when it gives up.
     *
     * @param  list<RetryAttempt>  $attempts
     * @return list<AgentLogLineData>
     */
    private function seriesLinesOf(array $attempts): array
    {
        $lines = [];

        foreach ($this->newestOfEachSeries($attempts) as $series => $newest) {
            $action = $newest->action;
            $retry = "{$newest->retry} of ".RetrySchedule::RETRY_LIMIT;

            if ($newest->outcome === RetryOutcome::Abandoned) {
                $lines[] = $this->failure(
                    "{$series}-abandoned",
                    $newest->updated_at,
                    AgentLogLineType::Abandoned,
                    $action->abandonedAfter($newest->retry, $newest->failure),
                    $newest->evidence ?? $newest->failure,
                );

                continue;
            }

            if (! $action->isShownWhileWaiting()) {
                continue;
            }

            // The chat counts the seconds down to retryAt itself, after these words.
            if ($newest->outcome === null) {
                $lines[] = $this->line(
                    "{$series}-retry",
                    $newest->created_at,
                    AgentLogLineType::Retrying,
                    "{$action->label()} failed · retry {$retry}",
                    $newest->retry_at,
                );
            }

            if ($newest->outcome === RetryOutcome::Succeeded) {
                $type = $action === RetriedAction::RequestTurn ? AgentLogLineType::TurnRequested : AgentLogLineType::TurnOpened;
                $lines[] = $this->line("{$series}-retry", $newest->updated_at, $type, $action->succeededOn($retry));
            }
        }

        return $lines;
    }

    /**
     * The technical details' retry lines: every row with its retry, wait, failure, evidence and outcome; a refused or
     * cancelled row reads as such, and only a series that gave up is a failure.
     *
     * @param  list<RetryAttempt>  $attempts
     * @return list<AgentLogLineData>
     */
    private function retryRowLinesOf(array $attempts): array
    {
        $lines = [];

        foreach ($attempts as $attempt) {
            $retry = "{$attempt->retry} of ".RetrySchedule::RETRY_LIMIT;

            $detail = implode(' · ', array_filter([
                $attempt->action->label(),
                "retry {$retry}",
                "waited {$attempt->wait_seconds} s",
                $attempt->failure,
                $attempt->evidence,
                $attempt->outcome?->label() ?? 'waiting',
            ]));

            $lines[] = $attempt->outcome === RetryOutcome::Abandoned
                ? $this->failure(
                    $attempt->id,
                    $attempt->updated_at,
                    AgentLogLineType::Abandoned,
                    $attempt->action->abandonedAfter($attempt->retry, $attempt->failure),
                    $attempt->evidence ?? $attempt->failure,
                )
                : $this->line($attempt->id, $attempt->created_at, AgentLogLineType::Retrying, $detail);
        }

        return $lines;
    }

    /**
     * The newest row of each retry series, by its series: a request's versions, a runtime's continuations, or a
     * process's reports.
     *
     * @param  list<RetryAttempt>  $attempts
     * @return array<string, RetryAttempt>
     */
    private function newestOfEachSeries(array $attempts): array
    {
        $newest = [];

        foreach ($attempts as $attempt) {
            $series = match ($attempt->action) {
                RetriedAction::RequestTurn, RetriedAction::TurnOpen => "request-{$attempt->driver_request_id}",
                RetriedAction::Continue => "continue-{$attempt->agent_runtime_id}",
                RetriedAction::WorkerReport => "report-{$attempt->host_process_id}",
            };

            $kept = $newest[$series] ?? null;

            $isNewer = $kept === null
                || $attempt->created_at->greaterThan($kept->created_at)
                || ($attempt->created_at->equalTo($kept->created_at) && $attempt->retry > $kept->retry);

            if ($isNewer) {
                $newest[$series] = $attempt;
            }
        }

        return $newest;
    }

    private function line(
        string $id,
        CarbonImmutable|null $at,
        AgentLogLineType $type,
        string $detail,
        CarbonImmutable|null $retryAt = null,
    ): AgentLogLineData {
        return AgentLogLineData::from([
            'id' => $id,
            'at' => $this->timeOf($at),
            'type' => $type,
            'title' => $type->title(),
            'detail' => ShownShellLine::of($detail),
            'isFailure' => false,
            'reason' => null,
            'evidence' => null,
            'retryAt' => $retryAt?->toIso8601String(),
        ]);
    }

    private function failure(
        string $id,
        CarbonImmutable|null $at,
        AgentLogLineType $type,
        string $reason,
        string $evidence,
    ): AgentLogLineData {
        $shownReason = ShownShellLine::of($reason);

        return AgentLogLineData::from([
            'id' => $id,
            'at' => $this->timeOf($at),
            'type' => $type,
            'title' => $type->title(),
            'detail' => $shownReason,
            'isFailure' => true,
            'reason' => $shownReason,
            'evidence' => ShownShellLine::of($evidence),
            'retryAt' => null,
        ]);
    }

    /**
     * How long a step took, in seconds with one decimal, after the joiner given; nothing when either moment is unknown.
     */
    private function tookOf(CarbonImmutable|null $from, CarbonImmutable|null $to, string $joiner = ' · '): string
    {
        if ($from === null || $to === null) {
            return '';
        }

        return $joiner.number_format(abs($to->diffInMilliseconds($from)) / 1000, 1).' s';
    }

    /**
     * How the host saw the process end, without its own evidence: its exit status, or its loss.
     */
    private function endedOf(HostProcess $process): string
    {
        if ($process->status === HostProcessStatus::Lost) {
            return 'was lost';
        }

        return "exited with status {$process->exit_code}";
    }

    private function timeOf(CarbonImmutable|null $at): string
    {
        return ($at ?? CarbonImmutable::now())->toIso8601String();
    }
}
