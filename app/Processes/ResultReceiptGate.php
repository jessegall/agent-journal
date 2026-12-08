<?php

declare(strict_types=1);

namespace App\Processes;

use App\Bus\Contracts\ResultReceiptGate as ResultReceiptsContract;
use App\Processes\Dtos\PublishedResult;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\ResultReceipt;
use App\Resolvers\Processes\ProcessRunResolver;
use PhpOption\Option;

/**
 * The selected project's current result receipts, read through named scopes.
 */
final readonly class ResultReceiptGate implements ResultReceiptsContract
{
    public function find(string $runId, string $receiptId): Option
    {
        $run = ProcessRunResolver::option($runId)->resolve();
        $receipt = $run->flatMap(static fn (ProcessRun $found) => $found->resultReceiptOf($receiptId));

        return $receipt->filter(self::isCurrent(...))->map($this->publishedOf(...));
    }

    public function forSegment(string $runId, string $segmentRunId): Option
    {
        $run = ProcessRunResolver::option($runId)->resolve();
        $receipt = $run->flatMap(static fn (ProcessRun $found) => $found->currentReceiptOf($segmentRunId));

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
