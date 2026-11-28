<?php

declare(strict_types=1);

namespace App\Problems;

use App\Problems\Values\InstallationProblemSnapshot;
use Carbon\CarbonImmutable;

/**
 * What one scan reads once and hands to every check: its time, the release the journal publishes (none while no
 * compatible release is published, which makes release problems unavailable) and the updater's snapshot.
 */
final readonly class ProblemScanContext
{
    /**
     * How long a genuine call failure lasts before it is a link error.
     */
    public const int LINK_GRACE_SECONDS = 60;

    /**
     * How long a contained host may stay quiet before it is a warning.
     */
    public const int QUIET_GRACE_SECONDS = 120;

    public function __construct(
        public CarbonImmutable $now,
        public ?string $publishedRelease,
        public InstallationProblemSnapshot $installation,
    ) {}

    public function linkCutoff(): CarbonImmutable
    {
        return $this->now->subSeconds(self::LINK_GRACE_SECONDS);
    }

    public function quietCutoff(): CarbonImmutable
    {
        return $this->now->subSeconds(self::QUIET_GRACE_SECONDS);
    }
}
