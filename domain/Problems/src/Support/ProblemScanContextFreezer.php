<?php

declare(strict_types=1);

namespace Domain\Problems\Support;

use App\Http\InstallationFaultReader;
use Carbon\CarbonImmutable;

/**
 * Freezes what a scan reads once: the updater's snapshot, at one time.
 *
 * @deprecated
 */
final readonly class ProblemScanContextFreezer
{
    public function __construct(private InstallationFaultReader $installation) {}

    public function read(): ProblemScanContext
    {
        $now = CarbonImmutable::now();

        return ProblemScanContext::at($now, $this->installation->read($now));
    }
}
