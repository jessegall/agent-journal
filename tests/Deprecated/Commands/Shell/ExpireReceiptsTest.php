<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Shell;

use App\Deprecated\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Deprecated\Shell\Commands\ExpireReceipts\ExpireReceiptsCommand;
use App\Deprecated\Shell\Enums\ReceiptStatus;
use App\Deprecated\Shell\Models\ShellReceipt;
use App\Deprecated\Support\ReceiptRetention;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * A receipt past its retention expires and keeps only its key; a receipt still in its retention keeps its answer, and a
 * pass expires at most its limit.
 */
#[TestsCommand(ExpireReceiptsCommand::class)]
final class ExpireReceiptsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_receipt_past_its_retention_expires_and_a_fresh_one_stays(): void
    {
        $owner = $this->journal->owner();
        $owner->asOwner(new IssueProjectExportAttemptCommand('digest-1'));
        $oldIds = self::receiptIds();
        $this->travel(ReceiptRetention::STANDARD_DAYS + 1)->days();
        $owner->asOwner(new IssueProjectExportAttemptCommand('digest-2'));
        $freshIds = array_values(array_diff(self::receiptIds(), $oldIds));

        $this->journal->asSystem(new ExpireReceiptsCommand());

        $this->assertNotSame([], $oldIds);
        $this->assertSame([ReceiptStatus::Expired], self::statusesOf($oldIds));
        $this->assertNotContains(ReceiptStatus::Expired, self::statusesOf($freshIds));
    }

    public function test_a_pass_expires_at_most_its_limit(): void
    {
        $owner = $this->journal->owner();
        $owner->asOwner(new IssueProjectExportAttemptCommand('digest-1'));
        $owner->asOwner(new IssueProjectExportAttemptCommand('digest-2'));
        $this->travel(ReceiptRetention::STANDARD_DAYS + 1)->days();

        $this->journal->asSystem(new ExpireReceiptsCommand(1));

        $expired = ShellReceipt::query()->withoutGlobalScopes()->where('status', ReceiptStatus::Expired->value)->count();
        $this->assertSame(1, $expired);
    }

    /**
     * @return array<mixed>
     */
    private static function receiptIds(): array
    {
        return ShellReceipt::query()->withoutGlobalScopes()->pluck('id')->all();
    }

    /**
     * @param  array<mixed>  $ids
     * @return list<mixed>
     */
    private static function statusesOf(array $ids): array
    {
        $statuses = ShellReceipt::query()->withoutGlobalScopes()->whereKey($ids)->get()->pluck('status')->all();

        return array_values(array_unique($statuses, SORT_REGULAR));
    }
}
