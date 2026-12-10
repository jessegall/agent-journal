<?php

declare(strict_types=1);

namespace Tests\Deprecated\Machinery\Bus;

use App\Deprecated\Bus\AdvisoryLock;
use Illuminate\Support\Facades\DB;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Database\PostgresLock;
use Tests\Deprecated\Support\Entries\Attributes\TestsMachinery;
use Tests\Deprecated\TestCase;

/**
 * An advisory lock is held by the open transaction from the work until the transaction ends, and with no transaction
 * open by the database session for the work alone.
 */
#[TestsMachinery(AdvisoryLock::class)]
final class AdvisoryLockTest extends TestCase
{
    use CommitsHookRecords;

    private const array TABLES = [];

    private const string NAME = 'journal.test-lock';

    public function test_a_transaction_holds_the_lock_past_the_work_until_it_ends(): void
    {
        $lock = $this->app->make(AdvisoryLock::class);

        $heldAfterWork = DB::transaction(function () use ($lock): bool {
            $this->assertSame('held', $lock->lock(self::NAME, fn () => $this->heldState()));

            return $this->heldState() === 'held';
        });

        $this->assertTrue($heldAfterWork);
        $this->assertSame('free', $this->heldState());
    }

    public function test_with_no_transaction_the_session_holds_the_lock_for_the_work_alone(): void
    {
        $during = $this->app->make(AdvisoryLock::class)->lock(self::NAME, fn () => $this->heldState());

        $this->assertSame('held', $during);
        $this->assertSame('free', $this->heldState());
    }

    private function heldState(): string
    {
        $isHeld = PostgresLock::holdsAdvisoryLock(AdvisoryLock::SPACE, self::NAME);

        return $isHeld ? 'held' : 'free';
    }
}
