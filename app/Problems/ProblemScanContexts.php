<?php

declare(strict_types=1);

namespace App\Problems;

use App\Connections\PublishedReleases;
use App\Web\InstallationFaults;
use Carbon\CarbonImmutable;

/**
 * Freezes what a scan reads once: the compatible published release and the updater's snapshot, at one time.
 */
final readonly class ProblemScanContexts
{
    public function __construct(private PublishedReleases $releases, private InstallationFaults $installation) {}

    public function read(): ProblemScanContext
    {
        $now = CarbonImmutable::now();
        $release = $this->releases->hasCompatibleRelease() ? $this->releases->current()->version : null;

        return new ProblemScanContext($now, $release, $this->installation->read($now));
    }
}
