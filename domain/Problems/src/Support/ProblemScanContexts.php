<?php

declare(strict_types=1);

namespace Domain\Problems\Support;

use App\Http\InstallationFaults;
use Carbon\CarbonImmutable;

/**
 * Freezes what a scan reads once: the updater's snapshot, at one time.
 */
final readonly class ProblemScanContexts
{
    public function __construct(private InstallationFaults $installation) {}

    public function read(): ProblemScanContext
    {
        $now = CarbonImmutable::now();

        return ProblemScanContext::at($now, $this->installation->read($now));
    }
}
