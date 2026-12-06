<?php

declare(strict_types=1);

namespace App\Processes;

use App\Bus\Contracts\ResultReceipts as ResultReceiptsContract;
use App\Processes\Models\ResultReceipt;
use App\Resolvers\Processes\ResultReceiptResolver;
use App\Support\Resolver\Attributes\Resolver;
use PhpOption\Option;

/**
 * The selected project's current result receipts, read through named scopes.
 */
final readonly class ResultReceipts implements ResultReceiptsContract
{
    public function __construct(#[Resolver] private ResultReceiptResolver $resultReceiptResolver) {}

    public function find(string $receiptId): Option
    {
        $receipt = $this->resultReceiptResolver->current($receiptId)->optional()->resolve();

        return $receipt->map(static fn (ResultReceipt $found) => $found->published());
    }

    public function forSegment(string $runId): Option
    {
        $receipt = $this->resultReceiptResolver->currentOfSegment($runId)->optional()->resolve();

        return $receipt->map(static fn (ResultReceipt $found) => $found->published());
    }
}
