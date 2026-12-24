<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts;

use App\Engine\Drivers\Accounts\Dto\UsageReceipt;
use Carbon\CarbonImmutable;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Str;

/**
 * Keeps which measurements were added to an account's week, in the transaction that adds them.
 */
final readonly class UsageReceiptLog
{
    /**
     * The table of the measurements.
     */
    private const string TABLE = 'account_usage_receipts';

    /**
     * How long a measurement is kept, in days; nothing sends one again after that.
     */
    private const int KEPT_DAYS = 60;

    public function __construct(private ConnectionInterface $database) {}

    /**
     * Keeps the measurement, and says whether it is new: one that was kept before is counted already.
     */
    public function keep(string $accountId, UsageReceipt $receipt, int $usedTokens): bool
    {
        $added = $this->database->table(self::TABLE)->insertOrIgnore([
            'id' => (string) Str::ulid(),
            'account_id' => $accountId,
            'receipt_key' => $receipt->key,
            'used_tokens' => $usedTokens,
            'measured_at' => $receipt->measuredAt,
            'created_at' => CarbonImmutable::now(),
        ]);

        return $added === 1;
    }

    /**
     * Lets go of the measurements nothing sends again.
     */
    public function deleteOld(): void
    {
        $oldest = CarbonImmutable::now()->subDays(self::KEPT_DAYS);

        $this->database->table(self::TABLE)->where('created_at', '<', $oldest)->delete();
    }
}
