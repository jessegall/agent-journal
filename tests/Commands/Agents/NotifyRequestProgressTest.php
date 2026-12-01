<?php

declare(strict_types=1);

namespace Tests\Commands\Agents;

use App\Access\Values\OwnerAuthority;
use App\Actors\Contracts\AgentTexts;
use App\Actors\Contracts\CurrentActorSetter;
use App\Agents\Commands\DeliverAgent\DeliverAgentCommand;
use App\Agents\Commands\NotifyRuntimeExit\NotifyRuntimeExitCommand;
use App\Agents\Commands\StopAgent\StopAgentCommand;
use App\Agents\Drivers\Commands\NotifyRequestProgress\NotifyRequestProgressCommand;
use App\Agents\Drivers\DefaultDrivers;
use App\Agents\Drivers\Enums\DriverFailure;
use App\Agents\Drivers\Enums\DriverType;
use App\Agents\Drivers\Enums\HostTurnRefusal;
use App\Agents\Drivers\Enums\PauseReason;
use App\Agents\Drivers\Enums\RequestOutcome;
use App\Agents\Drivers\Enums\RequestProgress;
use App\Agents\Drivers\Enums\RetryOutcome;
use App\Agents\Drivers\Values\RequestReportBinding;
use App\Agents\Enums\ConversationModeType;
use App\Exceptions\HostReportRefused;
use App\Hooks\ConversationVisits;
use App\Hosts\EnrolledHost;
use App\Models\Accounts\Account;
use App\Models\Agents\AgentRuntime;
use App\Models\Agents\AgentSession;
use App\Models\Drivers\DriverRequest;
use App\Models\Drivers\RetryAttempt;
use App\Models\Drivers\RuntimeEvent;
use App\Models\Projects\Host;
use App\Models\Sessions\SessionProcess;
use App\Models\Sessions\SessionRequest;
use App\Sessions\AgentTurnRequests;
use App\Sessions\Contracts\AgentDirectory;
use App\Sessions\Enums\SessionStatus;
use App\Sessions\Enums\StartOriginType;
use App\Sessions\Enums\StartReadiness;
use App\Sessions\Enums\StartRefusalReason;
use App\Sessions\InitialTurnRequestSettlement;
use App\Sessions\OpenedRuntime;
use App\Sessions\Values\StartPolicy;
use App\Support\ActorReference;
use App\Support\AgentStatus;
use App\Terminals\Commands\CancelKeyScript\CancelKeyScriptCommand;
use App\Terminals\Commands\ResumeKeyScript\ResumeKeyScriptCommand;
use App\Values\AgentText;
use App\Values\ClaimedRequest;
use App\Values\DriverReceipt;
use App\Values\ScriptProgress;
use App\Values\StackTarget;
use App\Values\StartRequest;
use App\Values\TurnEnd;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use PhpOption\None;
use Tests\Fixtures\Agents\TestSelections;
use Tests\Support\Agents\OpensLedgerRuntimes;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * A host reports how far a request got: a staged report gives the request back after a wait, the host's facts hold a
 * runtime for attention, an applied stop keeps stopping until its exit is proved, and a stopped key script resumes from
 * its step or is cancelled.
 */
#[TestsCommand(NotifyRequestProgressCommand::class)]
final class NotifyRequestProgressTest extends TestCase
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
        'retry_attempts',
        'driver_turns',
        'accounts',
        'active_accounts',
        'session_processes',
        'links',
        'session_requests',
        'runtime_events',
    ];

    /**
     * A host that could not start a turn, such as a prompt its screen did not let in, reports it staged and tries no
     * more: the journal takes the request back and offers it again once its wait has passed.
     */
    private const string CONVERSATION = 'conversation-1';

    public function test_a_staged_report_gives_the_request_back_to_be_offered_again_after_a_wait(): void
    {
        $now = CarbonImmutable::now();
        $this->journal->useServerClockAt($now);
        [$host, $opened] = $this->openHostClaimedRuntime(firstMessage: 'Behind a menu');
        $this->journal->claimRequestsOnHost($host->hostId, 10);

        $this->notifyProgress($host->hostId, $opened->firstRequestId, RequestProgress::Staged);

        $this->assertSame(
            RequestProgress::Accepted,
            DriverRequest::query()->findOrFail($opened->firstRequestId)->progress,
        );
        $tooSoon = $this->journal->claimRequestsOnHost($host->hostId, 10);
        $this->assertSame([], $tooSoon->requests);

        $this->journal->moveServerClockTo($now->addSeconds(3));
        $again = $this->journal->claimRequestsOnHost($host->hostId, 10);

        $this->assertSame(
            [$opened->firstRequestId],
            array_map(fn ($request): string => $request->requestId, $again->requests),
        );
    }

    public function test_a_message_sent_after_one_given_back_waits_behind_it_and_both_go_out_in_order(): void
    {
        $now = CarbonImmutable::now();
        $this->journal->useServerClockAt($now);
        [$host, $opened] = $this->openHostClaimedRuntime(firstMessage: 'First');
        $this->journal->claimRequestsOnHost($host->hostId, 10);
        $this->notifyProgress($host->hostId, $opened->firstRequestId, RequestProgress::Staged);
        $this->journal->asOwner(
            DeliverAgentCommand::text($this->agentIdOf($opened), $opened->sessionId, 'second', 'Second'),
        );

        $tooSoon = $this->journal->claimRequestsOnHost($host->hostId, 10);
        $this->journal->moveServerClockTo($now->addSeconds(3));
        $again = $this->journal->claimRequestsOnHost($host->hostId, 10);

        $this->assertSame([], $tooSoon->requests);
        $this->assertSame(
            [$opened->firstRequestId],
            array_slice(array_map(fn (ClaimedRequest $request) => $request->requestId, $again->requests), 0, 1),
        );
    }

    public function test_a_waiting_message_holds_back_only_its_own_runtime(): void
    {
        $now = CarbonImmutable::now();
        $this->journal->useServerClockAt($now);
        [$waitingHost, $waiting] = $this->openHostClaimedRuntime(firstMessage: 'Waits');
        $this->journal->claimRequestsOnHost($waitingHost->hostId, 10);
        $this->notifyProgress($waitingHost->hostId, $waiting->firstRequestId, RequestProgress::Staged);
        [$otherHost, $other] = $this->openHostClaimedRuntime(firstMessage: 'Goes on');

        $claimed = $this->journal->claimRequestsOnHost($otherHost->hostId, 10);

        $this->assertSame(
            [$other->firstRequestId],
            array_map(fn (ClaimedRequest $request) => $request->requestId, $claimed->requests),
        );
    }

    /**
     * The host reports plain facts and the journal chooses the hold: an account that is not signed in, and a stop the
     * host could not prove, each leave the runtime needing attention.
     */
    public function test_the_journal_holds_a_runtime_for_attention_from_the_hosts_facts(): void
    {
        [$host, $signedOut] = $this->openHostClaimedRuntime(firstMessage: 'Signed out');
        $this->journal->claimRequestsOnHost($host->hostId, 10);
        $turnRequest = DriverRequest::query()->findOrFail($signedOut->firstRequestId);
        $this->journal->asSystem(new NotifyRequestProgressCommand(
            $host->hostId,
            $turnRequest->id,
            $turnRequest->attempt_version,
            RequestProgress::Failed,
            null,
            RequestOutcome::Refused,
            refusal: HostTurnRefusal::NotSignedIn,
            hasCreatedNoProcess: true,
        ));

        [$stopHost, $stopped] = $this->openRuntime(driverType: DriverType::Headless);
        $stop = $this->asOwner(new StopAgentCommand($this->agentIdOf($stopped), $stopped->sessionId, 'stop-1'));
        $this->journal->claimRequestsOnHost($stopHost->hostId, 10);
        $this->journal->asSystem(new NotifyRequestProgressCommand(
            $stopHost->hostId,
            $stop->requestId,
            DriverRequest::query()->findOrFail($stop->requestId)->attempt_version,
            RequestProgress::Failed,
            null,
            RequestOutcome::StopUnconfirmed,
        ));

        $this->assertSame(
            [PauseReason::NeedsAttention, PauseReason::NeedsAttention],
            [
                AgentRuntime::query()->findOrFail($signedOut->runtimeId)->pause_reason,
                AgentRuntime::query()->findOrFail($stopped->runtimeId)->pause_reason,
            ],
        );
    }

    public function test_an_applied_stop_keeps_stopping_until_the_exit_of_its_generation_is_proved(): void
    {
        [$host, $opened] = $this->openHostClaimedRuntime();
        $agentId = $this->agentIdOf($opened);
        $runtime = AgentRuntime::query()->findOrFail($opened->runtimeId);
        $stop = $this->asOwner(
            new StopAgentCommand($agentId, $opened->sessionId, 'stop-1', $runtime->process_generation),
        );
        $this->journal->claimRequestsOnHost($host->hostId, 10);
        $this->notifyProgress($host->hostId, $stop->requestId, RequestProgress::Applied);

        $this->assertSame('Stopping', $this->statusOf($agentId)->label);

        $this->assertThrows(
            fn () => $this->journal->asSystem(
                new NotifyRuntimeExitCommand(
                    $host->hostId,
                    $opened->runtimeId,
                    $runtime->process_generation - 1,
                    'old exit',
                ),
            ),
            HostReportRefused::class,
        );
        $this->assertSame(SessionStatus::Active, AgentSession::query()->findOrFail($opened->sessionId)->status);

        $this->notifyExit($host, $opened);

        $this->assertSame('Idle', $this->statusOf($agentId)->label);
    }

    public function test_a_stopped_key_script_resumes_from_its_step_or_is_cancelled(): void
    {
        [$host, $opened] = $this->openHostClaimedRuntime();
        $resumed = DriverRequest::query()->findOrFail(
            $this->asOwner($this->keyScript($opened, 'ChangeModel', ['model' => 'gpt-6']))->requestId,
        );
        $cancelled = DriverRequest::query()->findOrFail(
            $this->asOwner($this->keyScript($opened, 'ChangeModel', ['model' => 'opus']))->requestId,
        );

        foreach ([
            $resumed,
            $cancelled,
        ] as $request) {
            $this->journal->asSystem(new NotifyRequestProgressCommand(
                $host->hostId,
                $request->id,
                $request->attempt_version,
                RequestProgress::Applying,
                null,
                null,
                new ScriptProgress(2, 7, 'paused: a user typed'),
            ));
            $request->refresh();
        }

        $attempt = $resumed->attempt_version;

        $this->asOwner(new ResumeKeyScriptCommand($resumed->id, $resumed->row_version, 'done typing'));
        $this->asOwner(new CancelKeyScriptCommand($cancelled->id, $cancelled->row_version, 'not needed'));

        $resumed->refresh();
        $this->assertSame(RequestProgress::Accepted, $resumed->progress);
        $this->assertSame([$attempt + 1, 2], [$resumed->attempt_version, $resumed->script_step]);
        $this->assertSame(RequestProgress::Cancelled, $cancelled->fresh()?->progress);
    }

    public function test_a_message_sent_during_startup_goes_out_once_after_the_bootstrap_proves_its_conversation(): void
    {
        [$host, $opened, $turnRequest, $record] = $this->startWithMessage();

        $this->assertSame([$turnRequest->id], $this->claimedIds($host));
        $this->assertSame(StartReadiness::PreparingIdentity, $record->refresh()->readiness);

        $this->notifyApplied($host, $turnRequest, self::CONVERSATION);

        $this->assertSame([$opened->firstRequestId], $this->claimedIds($host));
        $this->assertSame([], $this->claimedIds($host));
        $this->assertSame(
            [StartReadiness::Ready, self::CONVERSATION],
            [$record->refresh()->readiness, $record->native_id],
        );
    }

    public function test_a_start_whose_turn_request_proves_no_conversation_is_proved_by_the_conversation_its_hook_entered(): void
    {
        [$host, $opened, $turnRequest, $record] = $this->startWithMessage();
        $this->assertSame([$turnRequest->id], $this->claimedIds($host));

        // A terminal driver applies its turn request without naming the conversation; the message stays held.
        $this->notifyApplied($host, $turnRequest, null);
        $this->assertSame([], $this->claimedIds($host));

        DB::transaction(fn () => $this->app->make(ConversationVisits::class)->entered(
            $opened->sessionId,
            self::CONVERSATION,
            null,
            'session-start-1',
            CarbonImmutable::now(),
        ));

        $this->assertSame([$opened->firstRequestId], $this->claimedIds($host));
        $this->assertSame(StartReadiness::Ready, $record->refresh()->readiness);
    }

    public function test_only_the_initial_turn_request_of_a_preparing_start_is_claimed_as_its_bootstrap(): void
    {
        [$host, $opened, $turnRequest] = $this->startWithMessage();

        $bootstrap = $this->claimed($host);
        $this->notifyApplied($host, $turnRequest, self::CONVERSATION);
        $after = $this->claimed($host);

        $startReady = $this->app->make(AgentTexts::class)->render(AgentText::of('core.drivers.start_ready'));
        $this->assertSame(
            [[
                $turnRequest->id,
                true,
                $startReady,
            ]],
            array_map(
                fn (ClaimedRequest $request) => [
                    $request->requestId,
                    $request->shouldBootstrap,
                    $request->message,
                ],
                $bootstrap,
            ),
        );
        $this->assertSame(
            [[
                $opened->firstRequestId,
                false,
            ]],
            array_map(fn (ClaimedRequest $request) => [
                $request->requestId,
                $request->shouldBootstrap,
            ], $after),
        );
    }

    public function test_a_failed_bootstrap_leaves_the_start_holding_its_message(): void
    {
        [$host, $opened, $turnRequest, $record] = $this->startWithMessage();
        $this->claimedIds($host);
        $turnRequest->refresh();

        $this->journal->asSystem(new NotifyRequestProgressCommand(
            $host->hostId,
            $turnRequest->id,
            $turnRequest->attempt_version,
            RequestProgress::Failed,
            null,
            null,
        ));

        $this->assertNotSame(StartReadiness::Ready, $record->refresh()->readiness);
        $this->assertNotContains($opened->firstRequestId, $this->claimedIds($host));
        $this->assertSame(
            RequestProgress::Accepted,
            DriverRequest::query()->findOrFail($opened->firstRequestId)->progress,
        );
    }

    public function test_a_turn_whose_sign_in_was_refused_says_so_and_asks_for_a_check_of_its_account(): void
    {
        [$host, $opened, $turnRequest] = $this->startWithMessage();
        $this->claimedIds($host);
        $turnRequest->refresh();
        $refused = new TurnEnd(exitCode: 1, isResultRead: true, isResultError: true, failure: DriverFailure::AuthenticationFailed);

        $this->journal->asSystem(new NotifyRequestProgressCommand(
            $host->hostId,
            $turnRequest->id,
            $turnRequest->attempt_version,
            RequestProgress::Failed,
            null,
            null,
            turnEnd: $refused,
        ));

        $start = SessionProcess::findLatestOfSession($opened->sessionId);
        $account = Account::query()->whereKey($start?->account_id)->sole();
        $this->assertSame(
            [RequestOutcome::SignInRefused, $start?->account_generation],
            [$turnRequest->refresh()->outcome, $account->check_requested_generation],
        );
    }

    public function test_a_turn_request_that_fails_twice_retries_before_releasing_its_message_once(): void
    {
        $now = CarbonImmutable::now();
        $this->journal->useServerClockAt($now);
        [$host, $opened, $turnRequest] = $this->startWithMessage();
        $this->assertSame([$turnRequest->id], $this->claimedIds($host));

        foreach ([5, 10] as $wait) {
            $this->notifyProgress($host->hostId, $turnRequest->id, RequestProgress::Unavailable);
            $this->assertSame([], $this->claimedIds($host));
            $now = $now->addSeconds($wait);
            $this->journal->moveServerClockTo($now);
            $this->assertSame([$turnRequest->id], $this->claimedIds($host));
        }

        $this->notifyApplied($host, $turnRequest, self::CONVERSATION);

        $this->assertSame([$opened->firstRequestId], $this->claimedIds($host));
        $this->assertSame([], $this->claimedIds($host));
        $attempts = RetryAttempt::query()->ofSession($opened->sessionId)->orderBy('retry')->limit(4)->get();
        $this->assertSame([5, 10], $attempts->pluck('wait_seconds')->all());
        $this->assertSame([RetryOutcome::Failed, RetryOutcome::Succeeded], $attempts->pluck('outcome')->all());
    }

    public function test_a_turn_request_that_exhausts_its_three_retries_keeps_its_final_failure(): void
    {
        $now = CarbonImmutable::now();
        $this->journal->useServerClockAt($now);
        [$host, $opened, $turnRequest] = $this->startWithMessage();
        $this->assertSame([$turnRequest->id], $this->claimedIds($host));

        foreach ([5, 10, 20] as $wait) {
            $this->notifyProgress($host->hostId, $turnRequest->id, RequestProgress::Unavailable);
            $now = $now->addSeconds($wait);
            $this->journal->moveServerClockTo($now);
            $this->assertSame([$turnRequest->id], $this->claimedIds($host));
        }

        $start = $this->journal->startOfSession($opened->sessionId);
        $runtime = AgentRuntime::query()->findOrFail($opened->runtimeId);
        $binding = new RequestReportBinding($opened->sessionId, $start->id, $runtime->process_generation);
        $this->notifyProgress($host->hostId, $turnRequest->id, RequestProgress::Unavailable, $binding);

        $this->assertSame(RequestProgress::Unavailable, $turnRequest->refresh()->progress);
        $this->assertTrue($start->refresh()->isRefused());
        $attempts = RetryAttempt::query()->ofSession($opened->sessionId)->orderBy('retry')->limit(4)->get();
        $this->assertSame([5, 10, 20], $attempts->pluck('wait_seconds')->all());
        $this->assertSame(
            [RetryOutcome::Failed, RetryOutcome::Failed, RetryOutcome::Abandoned],
            $attempts->pluck('outcome')->all(),
        );
    }

    public function test_another_conversation_refuses_the_start_and_the_message_stays_held(): void
    {
        [$host, $opened, $turnRequest, $record] = $this->startWithMessage();
        $record->bindIdentity(self::CONVERSATION);
        $record->markIdentityUncertain();
        $this->claimedIds($host);

        $this->notifyApplied($host, $turnRequest, 'conversation-2');

        $this->assertSame(
            [StartReadiness::Refused, StartRefusalReason::IdentityMismatch->value],
            [$record->refresh()->readiness, $record->refusal_reason],
        );
        $this->assertSame([], $this->claimedIds($host));
        $this->assertSame(
            RequestProgress::Accepted,
            DriverRequest::query()->findOrFail($opened->firstRequestId)->progress,
        );
    }

    public function test_a_bootstrap_report_after_the_start_was_refused_changes_nothing(): void
    {
        [$host, , $turnRequest, $record] = $this->startWithMessage();
        $this->claimedIds($host);
        $record->refuseFor(StartRefusalReason::IdentityMismatch);

        $this->notifyApplied($host, $turnRequest, self::CONVERSATION);

        $this->assertSame([StartReadiness::Refused, null], [$record->refresh()->readiness, $record->native_id]);
        $this->assertSame([], $this->claimedIds($host));
    }

    public function test_a_turn_asked_for_again_while_the_claimed_one_ran_is_offered_again_once_it_is_applied(): void
    {
        [$host, $opened] = $this->openHostClaimedRuntime();
        $session = AgentSession::query()->findOrFail($opened->sessionId);
        $target = new StackTarget($session->agent_id, $session->id);
        $turns = $this->app->make(AgentTurnRequests::class);
        $running = $turns->request($target, 'first-turn');
        $this->assertContains($running->requestId, $this->claimedIds($host));

        $again = $turns->request($target, 'message-turn');
        $this->notifyApplied($host, DriverRequest::query()->findOrFail($running->requestId), null);

        $this->assertSame($running->requestId, $again->requestId);
        $this->assertSame(
            RequestProgress::Accepted,
            DriverRequest::query()->findOrFail($running->requestId)->progress,
        );
        $this->assertContains($running->requestId, $this->claimedIds($host));
    }

    public function test_a_numbered_report_sent_again_is_taken_once(): void
    {
        [$host, $opened] = $this->openHostClaimedRuntime();
        $receipt = $this->deliver($opened, 'replayed', 'Read the notes');
        $this->journal->claimRequestsOnHost($host->hostId, 10);

        $this->numberedReport($host->hostId, $receipt->requestId, RequestProgress::Applying, 1);
        $this->numberedReport($host->hostId, $receipt->requestId, RequestProgress::Applied, 2);
        $this->numberedReport($host->hostId, $receipt->requestId, RequestProgress::Applying, 1);

        $this->assertSame(RequestProgress::Applied, DriverRequest::query()->findOrFail($receipt->requestId)->progress);
        $this->assertSame(2, RuntimeEvent::query()->where('agent_runtime_id', $opened->runtimeId)->count());
    }

    private function statusOf(string $agentId): AgentStatus
    {
        $this->app->make(CurrentActorSetter::class)->set(ActorReference::forUser('owner'), new OwnerAuthority('test'));

        return $this->app->make(AgentDirectory::class)->visibleAgent($agentId)->status;
    }

    private function notifyExit(EnrolledHost $host, OpenedRuntime $opened): void
    {
        $generation = AgentRuntime::query()->findOrFail($opened->runtimeId)->process_generation;

        $this->journal->asSystem(
            new NotifyRuntimeExitCommand($host->hostId, $opened->runtimeId, $generation, 'exit code 0'),
        );
    }

    private function notifyProgress(
        string $hostId,
        string $requestId,
        RequestProgress $progress,
        RequestReportBinding|null $binding = null,
    ): void {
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
            binding: $binding,
        ));
    }

    private function startWithMessage(): array
    {
        [$host, $opened] = $this->openHostClaimedRuntime(firstMessage: 'Start with the plan.');
        $session = AgentSession::query()->findOrFail($opened->sessionId);
        $request = new StartRequest(
            TestSelections::requestId(),
            $session->agent_id,
            TestSelections::of(DefaultDrivers::CODEX),
            StartOriginType::MainStart,
            null,
            null,
            ConversationModeType::New,
            null,
            StartPolicy::withoutProfile(TestSelections::onHost()),
            driverType: DriverType::Headless,
        );
        $record = SessionRequest::create(
            $request,
            TestSelections::pinOf($request),
            ActorReference::system(),
            None::create(),
        );
        $record->startedAs($session);
        $receipt = $this->app->make(AgentTurnRequests::class)->request(
            new StackTarget($session->agent_id, $session->id),
            InitialTurnRequestSettlement::keyOf($session->id),
        );

        return [
            $host,
            $opened,
            DriverRequest::query()->findOrFail($receipt->requestId),
            $record,
        ];
    }

    /**
     * @return list<ClaimedRequest>
     */
    private function claimed(EnrolledHost $host): array
    {
        return $this->journal->claimRequestsOnHost($host->hostId, 10)->requests;
    }

    /**
     * @return list<string>
     */
    private function claimedIds(EnrolledHost $host): array
    {
        return array_map(fn (ClaimedRequest $request) => $request->requestId, $this->claimed($host));
    }

    private function notifyApplied(EnrolledHost $host, DriverRequest $turnRequest, string|null $conversation): void
    {
        $turnRequest->refresh();
        $this->journal->asSystem(new NotifyRequestProgressCommand(
            $host->hostId,
            $turnRequest->id,
            $turnRequest->attempt_version,
            RequestProgress::Applying,
            null,
            null,
        ));
        $this->journal->asSystem(new NotifyRequestProgressCommand(
            $host->hostId,
            $turnRequest->id,
            $turnRequest->attempt_version,
            RequestProgress::Applied,
            $conversation,
            null,
        ));
    }

    private function deliver(OpenedRuntime $opened, string $key, string $message): DriverReceipt
    {
        return $this->asOwner(DeliverAgentCommand::text($this->agentIdOf($opened), $opened->sessionId, $key, $message));
    }

    private function numberedReport(string $hostId, string $requestId, RequestProgress $progress, int $sequence): void
    {
        $request = DriverRequest::query()->findOrFail($requestId);
        $runtime = AgentRuntime::query()->findOrFail($request->agent_runtime_id);

        $this->journal->asSystem(new NotifyRequestProgressCommand(
            $hostId,
            $request->id,
            $request->attempt_version,
            $progress,
            null,
            null,
            binding: new RequestReportBinding($runtime->agent_session_id, null, $runtime->process_generation),
            sequence: $sequence,
        ));
    }
}
