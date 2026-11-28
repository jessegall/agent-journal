<?php

declare(strict_types=1);

namespace App\Problems;

use App\Models\Problems\Problem;
use App\Models\Projects\Host;
use App\Problems\Exceptions\ProblemRefused;

/**
 * A repairable problem and the host it is about, both locked, host first, and known to still belong together.
 */
final readonly class LockedProblemTarget
{
    public function __construct(
        public Host $host,
        public Problem $problem,
    ) {}

    /**
     * The release the problem's host is to be brought to.
     *
     * @throws ProblemRefused
     */
    public function release(): string
    {
        return $this->problem->observation->targetRelease ?? throw ProblemRefused::unavailable();
    }
}
