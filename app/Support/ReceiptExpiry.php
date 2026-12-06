<?php

declare(strict_types=1);

namespace App\Support;

use App\Resolvers\Shell\ShellReceiptResolver;
use App\Support\Resolver\Attributes\Resolver;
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

    public function __construct(#[Resolver(lock: true)]
        private ShellReceiptResolver $shellReceiptResolver) {}

    public function expirePastRetention(CarbonImmutable $now): int
    {
        $expired = 0;

        do {
            $receipts = $this->shellReceiptResolver->pastRetention($now, self::BATCH_LIMIT)->many()->resolve();
            $receipts->each->expire();
            $expired += $receipts->count();
        } while ($receipts->count() === self::BATCH_LIMIT);

        return $expired;
    }
}
