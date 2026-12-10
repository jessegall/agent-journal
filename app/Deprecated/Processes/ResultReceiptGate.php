<?php

declare(strict_types=1);

namespace App\Deprecated\Processes;

use App\Deprecated\Bus\Contracts\ResultReceiptGate as ResultReceiptsContract;
use App\Deprecated\Processes\Dtos\PublishedResult;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\ResultReceipt;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use PhpOption\Option;

/**
 * The selected project's current result receipts, read through named scopes.
 *
 * @deprecated
 */
final readonly class ResultReceiptGate implements ResultReceiptsContract
{
    public function find(string $runId, string $receiptId): Option
    {
        $run = ProcessRunResolver::option($runId)->resolve();

        return $run->flatMap(static fn (ProcessRun $found) => $found->currentResultOf($receiptId));
    }

    public function forSegment(string $runId, string $segmentRunId): Option
    {
        $run = ProcessRunResolver::option($runId)->resolve();
        $receipt = $run->flatMap(static fn (ProcessRun $found) => $found->currentReceiptOf($segmentRunId));

        return $receipt->map($this->publishedOf(...));
    }

    private function publishedOf(ResultReceipt $receipt): PublishedResult
    {
        return $receipt->published_result;
    }
}
