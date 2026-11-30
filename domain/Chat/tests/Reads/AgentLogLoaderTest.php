<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Reads;

use App\Agents\Drivers\Enums\RetriedAction;
use App\Agents\Drivers\Enums\RetryOutcome;
use App\Events\Sessions\RetryAttemptScheduled;
use App\Events\Sessions\RetryAttemptSettled;
use App\Events\Web\AgentActivityChanged;
use App\Events\Web\PageChanged;
use App\Exceptions\StackTargetRefused;
use App\Models\Drivers\DriverRequest;
use App\Models\Drivers\RetryAttempt;
use App\Sessions\OpenedRuntime;
use App\Support\StackTransaction;
use Carbon\CarbonImmutable;
use Domain\Chat\Data\AgentLogData;
use Domain\Chat\Data\AgentLogInput;
use Domain\Chat\Data\AgentLogLineData;
use Domain\Chat\Enums\AgentLogLineType;
use Domain\Chat\Http\Loaders\AgentLogLoader;
use Domain\Chat\Support\AgentStartLog;
use Domain\Chat\Tests\TestCase;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\Event;
use Tests\Support\Agents\OpensLedgerRuntimes;
use Tests\Support\Entries\Attributes\TestsRead;
use Tests\Support\RefreshHookDatabase;

/**
 * The chat's Technical details read an agent's starts from the journal's own records, newest first: a refused start
 * shows as failed, with the host's reason and the evidence behind it, in plain words that name no process id, server
 * path or request number; an agent out of sight is refused.
 */
#[TestsRead(AgentLogLoader::class)]
final class AgentLogLoaderTest extends TestCase
{
    use OpensLedgerRuntimes;
    use RefreshHookDatabase;

    private const string REFUSAL = 'Claude Code refused the sign-in of Work (Max)';

    public function test_the_log_lists_a_failed_start_with_its_reason(): void
    {
        [, $opened] = $this->openRuntime();
        $start = $this->journal->startOfSession($opened->sessionId);
        $start->refuse(self::REFUSAL);

        $log = $this->read($this->agentIdOf($opened));
        $shown = $log->starts[0];

        $refused = array_values(array_filter(
            $shown->lines,
            fn (AgentLogLineData $line) => $line->type === AgentLogLineType::StartRefused,
        ));

        $words = implode(' ', array_map(
            fn (AgentLogLineData $line) => "{$line->detail} {$line->evidence}",
            $shown->lines,
        ));

        $this->assertSame(
            [$opened->sessionId, 'Failed', true, 1, self::REFUSAL, true, false, false],
            [
                $shown->sessionId,
                $shown->outcome,
                $shown->hasFailed,
                count($refused),
                $refused[0]->reason,
                str_contains((string) $refused[0]->evidence, 'account '),
                str_contains($words, $start->id),
                str_contains($words, $start->directory),
            ],
        );
    }

    public function test_an_agent_the_viewer_cannot_see_is_refused(): void
    {
        $this->expectException(StackTargetRefused::class);

        $this->read('01m8dd0sct689m9bbtqr335rad');
    }

    public function test_the_technical_details_show_every_row_of_a_series_that_gave_up(): void
    {
        [, $opened] = $this->openRuntime(firstMessage: 'Start.');
        $this->givenUpSeries($opened, 'Docker was unreachable.');

        $lines = collect($this->read($this->agentIdOf($opened))->starts[0]->lines);
        $retrying = $lines->filter(fn (AgentLogLineData $line) => $line->type === AgentLogLineType::Retrying);
        $failure = $lines->sole(fn (AgentLogLineData $line) => $line->type === AgentLogLineType::Abandoned);

        $this->assertCount(2, $retrying);

        $this->assertTrue(
            $retrying->contains(fn (AgentLogLineData $line) => str_contains($line->detail, 'retry 2 of 3')),
        );

        $this->assertSame(
            [true, 'Docker was unreachable.', 'Turn open failed after 3 retries: Host unavailable.'],
            [$failure->isFailure, $failure->evidence, $failure->reason],
        );
    }

    public function test_the_chat_shows_a_series_that_gave_up_once_beside_a_long_history(): void
    {
        [, $opened] = $this->openRuntime(firstMessage: 'Start.');
        $this->givenUpSeries($opened, 'Docker was unreachable.');

        foreach (range(1, 55) as $continuation) {
            RetryAttempt::create($opened->runtimeId, RetriedAction::Continue, 1, 'The driver was down.', $this->now())
                ->settle(RetryOutcome::Succeeded);
        }

        $lines = collect($this->chatLines($opened));

        $this->assertSame(
            [1, 0],
            [
                $lines->filter(fn (AgentLogLineData $line) => $line->type === AgentLogLineType::Abandoned)->count(),
                $lines->filter(fn (AgentLogLineData $line) => $line->type === AgentLogLineType::Retrying)->count(),
            ],
        );
    }

    public function test_a_waiting_retry_counts_down_in_the_chat_and_shows_no_red_line(): void
    {
        $now = $this->now();
        $this->journal->useServerClockAt($now);
        [, $opened] = $this->openRuntime(firstMessage: 'Start.');
        $request = DriverRequest::query()->findOrFail($opened->firstRequestId);
        $waiting = $this->retryOf($request, 1, $now);

        $lines = $this->chatLines($opened);

        $retrying = array_values(array_filter(
            $lines,
            fn (AgentLogLineData $line) => $line->type === AgentLogLineType::Retrying,
        ));

        $this->assertSame(
            [['Turn open failed · retry 1 of 3', $waiting->retry_at->toIso8601String()], false],
            [
                [$retrying[0]->detail, $retrying[0]->retryAt],
                array_any($lines, fn (AgentLogLineData $line) => $line->isFailure),
            ],
        );
    }

    public function test_a_retry_that_went_through_names_its_own_subject(): void
    {
        [, $opened] = $this->openRuntime(firstMessage: 'Start.');
        $request = DriverRequest::query()->findOrFail($opened->firstRequestId);
        $this->retryOf($request, 1, $this->now())->settle(RetryOutcome::Succeeded);

        $succeeded = collect($this->chatLines($opened))
            ->sole(fn (AgentLogLineData $line) => str_contains($line->detail, 'on retry'));

        $this->assertSame(
            [AgentLogLineType::TurnOpened, 'Turn opened on retry 1 of 3'],
            [$succeeded->type, $succeeded->detail],
        );
    }

    public function test_refused_and_cancelled_rows_read_as_such_and_not_as_failures(): void
    {
        [, $opened] = $this->openRuntime(firstMessage: 'Start.');
        $request = DriverRequest::query()->findOrFail($opened->firstRequestId);
        $this->retryOf($request, 1, $this->now())->settle(RetryOutcome::Refused);
        $this->retryOf($request, 2, $this->now())->settle(RetryOutcome::Cancelled);

        $rows = collect($this->read($this->agentIdOf($opened))->starts[0]->lines)
            ->filter(fn (AgentLogLineData $line) => $line->type === AgentLogLineType::Retrying);

        $this->assertSame(
            [true, true, false],
            [
                $rows->contains(fn (AgentLogLineData $line) => str_ends_with($line->detail, 'refused')),
                $rows->contains(fn (AgentLogLineData $line) => str_ends_with($line->detail, 'cancelled')),
                $rows->contains(fn (AgentLogLineData $line) => $line->isFailure),
            ],
        );
    }

    public function test_the_conversation_builds_no_row_of_the_technical_details(): void
    {
        [, $opened] = $this->openRuntime(firstMessage: 'Start.');
        $this->givenUpSeries($opened, 'Docker was unreachable.');
        $rowIds = RetryAttempt::query()->ofSession($opened->sessionId)->pluck('id')->all();

        $shownIds = array_map(fn (AgentLogLineData $line) => $line->id, $this->chatLines($opened));

        $this->assertSame([], array_values(array_intersect($rowIds, $shownIds)));
    }

    public function test_opening_the_technical_details_reads_every_row_up_to_the_line_limit(): void
    {
        [, $opened] = $this->openRuntime(firstMessage: 'Start.');

        foreach (range(1, 55) as $continuation) {
            RetryAttempt::create($opened->runtimeId, RetriedAction::Continue, 1, 'The driver was down.', $this->now())
                ->settle(RetryOutcome::Succeeded);
        }

        $rows = collect($this->read($this->agentIdOf($opened))->starts[0]->lines)
            ->filter(fn (AgentLogLineData $line) => str_starts_with($line->detail, 'Continue · retry 1 of 3'));

        $this->assertCount(50, $rows);
    }

    public function test_scheduling_and_settling_a_retry_refresh_the_open_pages_of_that_session_only(): void
    {
        [, $opened] = $this->openRuntime(firstMessage: 'Start.');
        [, $other] = $this->openRuntime(firstMessage: 'Other.');
        Event::fake([PageChanged::class, AgentActivityChanged::class]);
        $facts = [];

        $this->app->make(Dispatcher::class)->listen(
            [RetryAttemptScheduled::class, RetryAttemptSettled::class],
            function (RetryAttemptScheduled|RetryAttemptSettled $fact) use (&$facts): void {
                $facts[] = [
                    $fact::class,
                    $fact->sessionId,
                ];
            },
        );

        $transaction = $this->app->make(StackTransaction::class);
        $request = DriverRequest::query()->findOrFail($opened->firstRequestId);

        $retry = $transaction->run(fn () => $this->retryOf($request, 1, $this->now()));
        $transaction->run(fn () => $retry->settle(RetryOutcome::Succeeded));

        $this->assertSame(
            [[RetryAttemptScheduled::class, $opened->sessionId], [RetryAttemptSettled::class, $opened->sessionId]],
            $facts,
        );

        $this->assertNotSame($other->sessionId, $opened->sessionId);
        Event::assertDispatchedTimes(AgentActivityChanged::class, 2);
        Event::assertNotDispatched(PageChanged::class);
    }

    /**
     * Three retries of the runtime's first request: two failed and the last gave up with the evidence given.
     */
    private function givenUpSeries(OpenedRuntime $opened, string $evidence): void
    {
        $request = DriverRequest::query()->findOrFail($opened->firstRequestId);
        $now = $this->now();

        foreach ([
            1,
            2,
            3,
        ] as $retry) {
            $attempt = $this->retryOf($request, $retry, $now);
            $attempt->settle($retry === 3 ? RetryOutcome::Abandoned : RetryOutcome::Failed, $evidence);
            $now = $attempt->retry_at;
        }
    }

    private function retryOf(DriverRequest $request, int $retry, CarbonImmutable $now): RetryAttempt
    {
        return RetryAttempt::create(
            $request->agent_runtime_id,
            RetriedAction::TurnOpen,
            $retry,
            'Host unavailable.',
            $now,
            $request->id,
            $request->attempt_version + $retry - 1,
        );
    }

    /**
     * @return list<AgentLogLineData>
     */
    private function chatLines(OpenedRuntime $opened): array
    {
        return $this->app->make(AgentStartLog::class)->newestStartLines($this->agentIdOf($opened));
    }

    private function now(): CarbonImmutable
    {
        return CarbonImmutable::now()->startOfSecond();
    }

    private function read(string $agent): AgentLogData
    {
        return $this->app->make(AgentLogLoader::class)(AgentLogInput::validateAndCreate(['agent' => $agent]));
    }
}
