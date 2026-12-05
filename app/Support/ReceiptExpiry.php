<?php

declare(strict_types=1);

namespace App\Support;

use App\Shell\Models\ShellReceipt;
use Carbon\CarbonImmutable;

/**
 * Expires the command receipts past their retention: each keeps its key, refused for good, and forgets its result.
 */
final readonly class ReceiptExpiry
{
    /**
     * The most receipts one batch expires.
     */
    private const int BATCH_LIMIT = 200;

    public function expirePastRetention(CarbonImmutable $now): int
    {
        $expired = 0;

        do {
            $receipts = ShellReceipt::findLockedPastRetention($now, self::BATCH_LIMIT);
            $receipts->each->expire();
            $expired += $receipts->count();
        } while ($receipts->count() === self::BATCH_LIMIT);

        return $expired;
    }
}
