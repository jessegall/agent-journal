<?php

declare(strict_types=1);

namespace Tests\Machinery\Drivers;

use App\Agents\Drivers\Enums\RetriedAction;
use App\Agents\Drivers\Enums\RetryOutcome;
use App\Jobs\ContinueAgentWhenDue;
use App\Models\Drivers\RetryAttempt;
use App\Support\StackTransaction;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\TestIds;
use Tests\TestCase;

/**
 * A retry row's outcome only moves forward from pending, and a due row is claimed by one caller only.
 */
#[TestsMachinery(RetryAttempt::class)]
final class RetryAttemptTest extends TestCase
{
    use RefreshHookDatabase;

    private const string NOW = '2026-11-28 12:00:00';

    protected function setUp(): void
    {
        parent::setUp();
        // The sync queue would run a scheduled retry at once, before its time, and settle the row under the test.
        Queue::fake([ContinueAgentWhenDue::class]);
    }

    public function test_a_row_with_no_runtime_saves(): void
    {
        $attempt = $this->failedContinue();

        $this->assertNull(RetryAttempt::query()->findOrFail($attempt->id)->agent_runtime_id);
    }

    public function test_settling_a_settled_row_returns_false_and_changes_nothing(): void
    {
        $attempt = $this->failedContinue();
        $this->assertTrue($this->transaction(fn () => $attempt->settle(RetryOutcome::Failed, 'first')));

        $settledAgain = $this->transaction(fn () => $attempt->settle(RetryOutcome::Succeeded, 'second'));

        $kept = RetryAttempt::query()->findOrFail($attempt->id);
        $this->assertSame([false, RetryOutcome::Failed, 'first'], [$settledAgain, $kept->outcome, $kept->evidence]);
    }

    public function test_a_given_up_row_is_never_rewritten_from_a_stale_copy(): void
    {
        $attempt = $this->failedContinue();
        $stale = RetryAttempt::query()->findOrFail($attempt->id);
        $this->transaction(fn () => $attempt->settle(RetryOutcome::Abandoned, 'the last retry failed'));

        $rewritten = $this->transaction(fn () => $stale->settle(RetryOutcome::Succeeded));

        $kept = RetryAttempt::query()->findOrFail($attempt->id);
        $this->assertSame([false, RetryOutcome::Abandoned], [$rewritten, $kept->outcome]);
    }

    public function test_a_due_row_claimed_twice_is_given_once(): void
    {
        $attempt = $this->failedContinue();
        $stale = RetryAttempt::query()->findOrFail($attempt->id);
        $due = CarbonImmutable::parse(self::NOW)->addSeconds($attempt->wait_seconds);

        $claims = [
            $this->transaction(fn () => $attempt->claimDue($due)),
            $this->transaction(fn () => $stale->claimDue($due)),
        ];

        $this->assertSame([true, false], $claims);
        $this->assertEquals($due, RetryAttempt::query()->findOrFail($attempt->id)->ran_at);
    }

    public function test_a_row_before_its_time_is_not_claimed(): void
    {
        $attempt = $this->failedContinue();

        $this->assertFalse($this->transaction(fn () => $attempt->claimDue(CarbonImmutable::parse(self::NOW))));
    }

    public function test_the_sweep_reads_the_oldest_due_row_of_each_runtime_before_its_limit(): void
    {
        $now = CarbonImmutable::parse(self::NOW);
        $oldest = [];

        foreach ([1, 2, 3] as $runtime) {
            foreach ([3, 2, 1] as $minutesAgo) {
                $row = $this->transaction(fn () => RetryAttempt::create(
                    null,
                    RetriedAction::RequestTurn,
                    1,
                    'the turn request failed',
                    $now->subMinutes($minutesAgo + $runtime * 10),
                ));
                RetryAttempt::query()->whereKey($row->id)->update(['agent_runtime_id' => TestIds::of($runtime)]);
                $oldest[$runtime] ??= $row->id;
            }
        }

        $swept = RetryAttempt::findFirstDueOfRuntimes($now, [RetriedAction::RequestTurn], 2);

        $this->assertSame(
            [$oldest[3], $oldest[2]],
            array_map(fn (RetryAttempt $row) => $row->id, $swept),
        );
    }

    /**
     * A retry attempt of a continue that failed once, saved now.
     */
    private function failedContinue(): RetryAttempt
    {
        return $this->transaction(fn () => RetryAttempt::create(
            null,
            RetriedAction::Continue,
            1,
            'the turn request failed',
            CarbonImmutable::parse(self::NOW),
        ));
    }

    /**
     * @template TResult
     *
     * @param  Closure(): TResult  $work
     * @return TResult
     */
    private function transaction(Closure $work): mixed
    {
        return $this->app->make(StackTransaction::class)->run($work);
    }
}
