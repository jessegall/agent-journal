<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts;

use App\Deprecated\Processes\Dtos\PublishedResult;
use PhpOption\Option;

/**
 * The one gate every consumer reads results through: a current receipt of the
 * project, or none; a superseded receipt is never answered.
 *
 * @deprecated
 */
interface ResultReceiptGate
{
    /**
     * @return Option<PublishedResult>
     */
    public function find(string $runId, string $receiptId): Option;

    /**
     * @return Option<PublishedResult>
     */
    public function forSegment(string $runId, string $segmentRunId): Option;
}
