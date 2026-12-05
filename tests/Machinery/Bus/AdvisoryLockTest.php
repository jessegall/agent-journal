<?php

declare(strict_types=1);

namespace Tests\Machinery\Bus;

use App\Bus\AdvisoryLock;
use Illuminate\Support\Facades\DB;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsMachinery;
use Tests\TestCase;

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
        $isHeld = DB::table('pg_locks')
            ->where('locktype', 'advisory')
            ->where('classid', AdvisoryLock::SPACE)
            ->whereRaw('objid = hashtext(?)::oid', [self::NAME])
            ->whereRaw('pid = pg_backend_pid()')
            ->exists();

        return $isHeld ? 'held' : 'free';
    }
}
