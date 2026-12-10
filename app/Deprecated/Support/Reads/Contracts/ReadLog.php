<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Reads\Contracts;

use App\Deprecated\Support\Reads\Dtos\ReadCount;

/**
 * What other Core areas use of the Reads area's ReadLog.
 *
 * @deprecated
 */
interface ReadLog
{
    /**
     * Logs how many rows the read of the label took.
     */
    public function record(string $label, ReadCount $counts): void;
}
