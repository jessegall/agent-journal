<?php

declare(strict_types=1);

namespace App\Support\Reads\Contracts;

use App\Support\Reads\Data\ReadCounts;

/**
 * What other Core areas use of the Reads area's ReadLog.
 */
interface ReadLog
{
    /**
     * Logs how many rows the read of the label took.
     */
    public function record(string $label, ReadCounts $counts): void;
}
