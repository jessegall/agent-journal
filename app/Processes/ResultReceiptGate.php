<?php

declare(strict_types=1);

namespace App\Processes;

use App\Bus\Contracts\ResultReceiptGate as ResultReceiptsContract;
use App\Processes\Dtos\PublishedResult;
use App\Processes\Models\ResultReceipt;
use App\Resolvers\Processes\ResultReceiptResolver;
use App\Resolvers\Processes\SegmentRunResolver;
use App\Support\Resolver\Attributes\Resolver;
use PhpOption\Option;

/**
 * The selected project's current result receipts, read through named scopes.
 */
final readonly class ResultReceiptGate implements ResultReceiptsContract
{
    public function __construct(
        #[Resolver]
        private ResultReceiptResolver $resultReceiptResolver,
        #[Resolver]
        private SegmentRunResolver $segmentRunResolver,
    ) {}

    public function find(string $receiptId): Option
    {
        $receipt = $this->resultReceiptResolver->current($receiptId)->optional()->resolve();

        return $receipt->map($this->publishedOf(...));
    }

    public function forSegment(string $runId): Option
    {
        $receipt = $this->resultReceiptResolver->currentForSegment($runId)->optional()->resolve();

        return $receipt->map($this->publishedOf(...));
    }

    private function publishedOf(ResultReceipt $receipt): PublishedResult
    {
        $operation = $this->segmentRunResolver->operationFor($receipt->segment_run_id)->resolve();

        return $receipt->published($operation);
    }
}
