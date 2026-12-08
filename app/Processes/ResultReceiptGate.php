<?php

declare(strict_types=1);

namespace App\Processes;

use App\Bus\Contracts\ResultReceiptGate as ResultReceiptsContract;
use App\Processes\Dtos\PublishedResult;
use App\Processes\Models\ResultReceipt;
use App\Resolvers\Processes\ResultReceiptResolver;
use App\Resolvers\Processes\SegmentReceiptResolver;
use PhpOption\Option;

/**
 * The selected project's current result receipts, read through named scopes.
 */
final readonly class ResultReceiptGate implements ResultReceiptsContract
{
    public function find(string $receiptId): Option
    {
        $receipt = ResultReceiptResolver::option($receiptId)->resolve()->filter(self::isCurrent(...));

        return $receipt->map($this->publishedOf(...));
    }

    public function forSegment(string $runId): Option
    {
        $receipt = SegmentReceiptResolver::of($runId)->resolve();

        return $receipt->map($this->publishedOf(...));
    }

    private function publishedOf(ResultReceipt $receipt): PublishedResult
    {
        $operation = $receipt->segmentRun->operation;

        return $receipt->published($operation);
    }

    private static function isCurrent(ResultReceipt $receipt): bool
    {
        return $receipt->isCurrent();
    }
}
