<?php

declare(strict_types=1);

namespace App\Support;

use App\Resolvers\Shell\ShellReceiptResolver;
use App\Shell\Models\ShellReceipt;
use App\Support\Resolver\Attributes\Lock;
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

    /**
     * @param  ShellReceiptResolver<ShellReceipt>  $receipt
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ShellReceiptResolver $receipt,

    ) {}

    public function expirePastRetention(CarbonImmutable $now): int
    {
        $expired = 0;

        do {
            $receipts = $this->receipt->pastRetention($now, self::BATCH_LIMIT)->locked()->many()->resolve();
            $receipts->each->expire();
            $expired += $receipts->count();
        } while ($receipts->count() === self::BATCH_LIMIT);

        return $expired;
    }
}
