<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Agents\Commands\DeliverAgent\DeliverAgentCommand;
use App\Agents\Drivers\Commands\NotifyRequestProgress\NotifyRequestProgressCommand;
use App\Agents\Drivers\Commands\RetryDriverRequest\RetryDriverRequestCommand;
use App\Agents\Drivers\Enums\HostTurnRefusal;
use App\Agents\Drivers\Enums\RequestOutcome;
use App\Agents\Drivers\Enums\RequestProgress;
use App\Agents\Drivers\Enums\RetriedAction;
use App\Agents\Drivers\Enums\RetryOutcome;
use App\Agents\Drivers\Work\RequestRetries;
use App\Exceptions\DriverRequestRefused;
use App\Exceptions\HostReportRefused;
use App\Models\Agents\AgentRuntime;
use App\Models\Drivers\DriverRequest;
use App\Models\Drivers\RetryAttempt;
use App\Models\Projects\Host;
use App\Sessions\OpenedRuntime;
use App\Support\StackTransaction;
use App\Values\DriverReceipt;
use App\Values\RetrySchedule;
use Carbon\CarbonImmutable;
use Closure;
use Tests\Support\Agents\OpensLedgerRuntimes;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * Retrying a failed request starts a new attempt and refuses reports of the old one; a request the host reported
 * unavailable stays unavailable and a failure stays failed.
 */
#[TestsCommand(RetryDriverRequestCommand::class)]
final class RetryDriverRequestTest extends TestCase
{
    use CommitsHookRows;
    use OpensLedgerRuntimes;

    private const array TABLES = [
        'agents',
        'agent_sessions',
        'session_tokens',
        'agent_stacks',
        'hook_calls',
        'hosts',
        'agent_runtimes',
        'driver_requests',
        'driver_turns',
        'accounts',
        'active_accounts',
        'session_processes',
        'links',
        'retry_attempts',
    ];

    public function test_a_host_report_of_unavailable_leaves_the_request_unavailable_and_a_failure_stays_failed(): void
    {
        [$host, $opened] = $this->openRuntime();
        $unavailable = $this->deliver($opened, 'host-restarted', 'Hello');
        $failed = $this->deliver($opened, 'host-refused', 'Hello again');
        $this->journal->claimRequestsOnHost($host->hostId, 10);
        $this->notifyProgress($host->hostId, $unavailable->requestId, RequestProgress::Unavailable);
        $this->notifyProgress($host->hostId, $failed->requestId, RequestProgress::Failed);

        $request = DriverRequest::query()->findOrFail($unavailable->requestId);

        $this->assertSame(RequestProgress::Unavailable, $request->progress);
        $this->assertSame(RequestOutcome::EntryUnavailable, $request->outcome);
        $this->assertSame(RequestProgress::Failed, DriverRequest::query()->findOrFail($failed->requestId)->progress);

        $this->asOwner(new RetryDriverRequestCommand($request->id, $request->row_version, 'the runtime is back'));

        $this->assertSame(RequestProgress::Accepted, $request->fresh()?->progress);
    }

    public function test_retrying_a_failed_request_starts_a_new_attempt_and_refuses_reports_of_the_old_one(): void
    {
        [$host, $opened] = $this->openRuntime();
        $receipt = $this->deliver($opened, 'fails-once', 'Hello');
        $this->journal->claimRequestsOnHost($host->hostId, 10);
        $request = DriverRequest::query()->findOrFail($receipt->requestId);
        $oldAttempt = $request->attempt_version;
        $this->journal->asSystem(new NotifyRequestProgressCommand(
            $host->hostId,
            $request->id,
            $oldAttempt,
            RequestProgress::Failed,
            null,
            RequestOutcome::EntryUnavailable,
            refusal: HostTurnRefusal::ContainerUnavailable,
            hasCreatedNoProcess: true,
        ));
        $request->refresh();

        $this->asOwner(new RetryDriverRequestCommand($request->id, $request->row_version, 'the entry is back'));

        $request->refresh();
        $this->assertSame(
            [RequestProgress::Accepted, $oldAttempt + 1],
            [$request->progress, $request->attempt_version],
        );
        $this->expectException(HostReportRefused::class);
        $this->journal->asSystem(new NotifyRequestProgressCommand(
            $host->hostId,
            $request->id,
            $oldAttempt,
            RequestProgress::Applied,
            'late',
            null,
        ));
    }

    public function test_a_proven_no_effect_failure_is_retried_once_from_two_tabs(): void
    {
        [$host, $opened] = $this->openRuntime();
        $receipt = $this->deliver($opened, 'two-tabs', 'Hello');
        $this->journal->claimRequestsOnHost($host->hostId, 10);
        $this->notifyProgress($host->hostId, $receipt->requestId, RequestProgress::Failed);
        $read = DriverRequest::query()->findOrFail($receipt->requestId);

        $first = $this->asOwner(new RetryDriverRequestCommand($read->id, $read->row_version, 'first tab'));
        $second = $this->asOwner(new RetryDriverRequestCommand($read->id, $read->row_version, 'second tab'));

        $this->assertSame($first, $second);
        $this->assertSame($read->attempt_version + 1, $read->fresh()?->attempt_version);
    }

    public function test_a_failure_without_proof_that_nothing_ran_is_not_retried(): void
    {
        [$host, $opened] = $this->openRuntime();
        $receipt = $this->deliver($opened, 'unproven', 'Hello');
        $this->journal->claimRequestsOnHost($host->hostId, 10);
        $request = DriverRequest::query()->findOrFail($receipt->requestId);
        $this->journal->asSystem(new NotifyRequestProgressCommand(
            $host->hostId,
            $request->id,
            $request->attempt_version,
            RequestProgress::Failed,
            null,
            RequestOutcome::Refused,
        ));
        $request->refresh();

        $this->assertThrows(
            fn () => $this->asOwner(new RetryDriverRequestCommand($request->id, $request->row_version, 'again')),
            DriverRequestRefused::class,
            DriverRequestRefused::noEffectUnproven($request->id)->getMessage(),
        );
    }

    public function test_a_report_of_an_attempt_not_made_yet_is_refused(): void
    {
        [$host, $opened] = $this->openRuntime();
        $receipt = $this->deliver($opened, 'newer', 'Hello');
        $this->journal->claimRequestsOnHost($host->hostId, 10);
        $request = DriverRequest::query()->findOrFail($receipt->requestId);

        $this->assertThrows(
            fn () => $this->journal->asSystem(new NotifyRequestProgressCommand(
                $host->hostId,
                $request->id,
                $request->attempt_version + 1,
                RequestProgress::Applying,
                null,
                null,
            )),
            HostReportRefused::class,
        );
        $this->assertSame($request->progress, $request->refresh()->progress);
    }

    public function test_the_users_retry_settles_the_pending_retry_of_the_old_version_cancelled(): void
    {
        [$host, $opened] = $this->openRuntime();
        $receipt = $this->deliver($opened, 'pending', 'Hello');
        $pending = $this->retriedOnce(DriverRequest::query()->findOrFail($receipt->requestId));
        $this->journal->claimRequestsOnHost($host->hostId, 10);
        // The retried attempt fails with its retry row still waiting, as when the host refused it without a report.
        $request = DriverRequest::query()->findOrFail($receipt->requestId);
        $this->transaction(function () use ($request): void {
            $request->markUnavailable(RequestOutcome::EntryUnavailable);
            $request->recordRefusal(HostTurnRefusal::ContainerUnavailable, true);
        });

        $this->asOwner(new RetryDriverRequestCommand($request->id, $request->refresh()->row_version, 'again'));

        $this->assertSame(RetryOutcome::Cancelled, $pending->refresh()->outcome);
    }

    public function test_the_users_retry_after_a_given_up_series_starts_a_new_series_at_retry_one(): void
    {
        [$host, $opened] = $this->openRuntime();
        $receipt = $this->deliver($opened, 'given-up', 'Hello');
        $this->journal->claimRequestsOnHost($host->hostId, 10);
        $this->notifyProgress($host->hostId, $receipt->requestId, RequestProgress::Failed);
        $request = DriverRequest::query()->findOrFail($receipt->requestId);
        $givenUp = $this->retryRow($request, RetrySchedule::RETRY_LIMIT);
        $this->journal->service(StackTransaction::class)->run(
            fn () => $givenUp->settle(RetryOutcome::Abandoned, 'The last retry failed.'),
        );

        $this->asOwner(new RetryDriverRequestCommand($request->id, $request->row_version, 'again'));
        $this->journal->claimRequestsOnHost($host->hostId, 10);
        $this->notifyProgress($host->hostId, $receipt->requestId, RequestProgress::Failed);
        $retried = $this->journal->service(StackTransaction::class)->run(fn () => $this->journal
            ->service(RequestRetries::class)
            ->retryIfSafe(
                DriverRequest::query()->findOrFail($receipt->requestId),
                RetriedAction::TurnOpen,
                'The request failed again.',
            ));

        $series = RetryAttempt::query()->where('driver_request_id', $request->id)->orderBy('created_at')->get();
        $this->assertTrue($retried);
        $this->assertSame(
            [[RetrySchedule::RETRY_LIMIT, RetryOutcome::Abandoned, 'The last retry failed.'], [1, null, null]],
            $series->map(fn (RetryAttempt $row) => [$row->retry, $row->outcome, $row->evidence])->all(),
        );
    }

    public function test_an_applied_attempt_after_a_given_up_series_changes_nothing(): void
    {
        [$host, $opened] = $this->openRuntime();
        $receipt = $this->deliver($opened, 'applied', 'Hello');
        $this->journal->claimRequestsOnHost($host->hostId, 10);
        $request = DriverRequest::query()->findOrFail($receipt->requestId);
        $givenUp = $this->retryRow($request, RetrySchedule::RETRY_LIMIT);
        $this->transaction(fn () => $givenUp->settle(RetryOutcome::Abandoned, 'The last retry failed.'));

        foreach ([RequestProgress::Applying, RequestProgress::Applied] as $progress) {
            $this->journal->asSystem(new NotifyRequestProgressCommand(
                $host->hostId,
                $request->id,
                $request->attempt_version,
                $progress,
                null,
                null,
            ));
        }

        $this->assertSame(
            [RetryOutcome::Abandoned, 'The last retry failed.'],
            [$givenUp->refresh()->outcome, $givenUp->evidence],
        );
    }

    public function test_a_cancelled_request_settles_its_waiting_retry_cancelled(): void
    {
        [$host, $opened] = $this->openRuntime();
        $receipt = $this->deliver($opened, 'cancelled', 'Hello');
        $pending = $this->retriedOnce(DriverRequest::query()->findOrFail($receipt->requestId));

        $this->transaction(fn () => DriverRequest::query()->findOrFail($receipt->requestId)->cancel());

        $this->assertSame(RetryOutcome::Cancelled, $pending->refresh()->outcome);
    }

    public function test_an_ended_runtime_settles_its_waiting_retries_cancelled(): void
    {
        [, $opened] = $this->openRuntime();
        $receipt = $this->deliver($opened, 'ended', 'Hello');
        $pending = $this->retryRow(DriverRequest::query()->findOrFail($receipt->requestId), 1);
        $runtime = AgentRuntime::query()->findOrFail($opened->runtimeId);

        $this->transaction(fn () => $runtime->closeAfterExit());

        $this->assertSame(RetryOutcome::Cancelled, $pending->refresh()->outcome);
    }

    public function test_a_refusal_that_needs_attention_ends_its_series_refused_and_any_other_failed(): void
    {
        $this->assertSame(
            [RetryOutcome::Refused, RetryOutcome::Failed, RetryOutcome::Failed],
            [
                RequestRetries::outcomeOfRefusal(HostTurnRefusal::NotSignedIn),
                RequestRetries::outcomeOfRefusal(HostTurnRefusal::ContainerUnavailable),
                RequestRetries::outcomeOfRefusal(null),
            ],
        );
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function transaction(Closure $work): mixed
    {
        return $this->journal->service(StackTransaction::class)->run($work);
    }

    /**
     * The request given back for its first retry, as RequestRetries::retryIfSafe does: its attempt moves to 1 and
     * the waiting row of that attempt is kept.
     */
    private function retriedOnce(DriverRequest $request): RetryAttempt
    {
        return $this->transaction(function () use ($request): RetryAttempt {
            $now = CarbonImmutable::now();
            $request->retryAfter($now);

            return RetryAttempt::create(
                $request->agent_runtime_id,
                RetriedAction::TurnOpen,
                1,
                'The request failed.',
                $now,
                $request->id,
                $request->attempt_version,
            );
        });
    }

    /**
     * A pending retry row that made the request's current attempt, as the given retry of its series.
     */
    private function retryRow(DriverRequest $request, int $retry): RetryAttempt
    {
        return $this->journal->service(StackTransaction::class)->run(fn () => RetryAttempt::create(
            $request->agent_runtime_id,
            RetriedAction::TurnOpen,
            $retry,
            'The request failed.',
            CarbonImmutable::now(),
            $request->id,
            $request->attempt_version,
        ));
    }

    private function deliver(OpenedRuntime $opened, string $key, string $message): DriverReceipt
    {
        return $this->asOwner(DeliverAgentCommand::text($this->agentIdOf($opened), $opened->sessionId, $key, $message));
    }

    private function notifyProgress(string $hostId, string $requestId, RequestProgress $progress): void
    {
        $request = DriverRequest::query()->findOrFail($requestId);

        $this->journal->asSystem(new NotifyRequestProgressCommand(
            $hostId,
            $request->id,
            $request->attempt_version,
            $progress,
            null,
            RequestOutcome::EntryUnavailable,
            refusal: HostTurnRefusal::ContainerUnavailable,
            hasCreatedNoProcess: true,
        ));
    }
}
