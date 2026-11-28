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

    /**
     * @param  string  $scannedAt  the scan's frozen time in ISO 8601, so the command that carries it holds plain text
     */
    public function __construct(
        public string $scannedAt,
        public string|null $publishedRelease,
        public InstallationProblemSnapshot $installation,
    ) {}

    public static function at(
        CarbonImmutable $now,
        string|null $publishedRelease,
        InstallationProblemSnapshot $installation,
    ): self {
        return new self($now->toIso8601ZuluString('microsecond'), $publishedRelease, $installation);
    }

    /**
     * The scan's frozen time, the same for every subject it reconciles.
     */
    public function now(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->scannedAt);
    }

    public function linkCutoff(): CarbonImmutable
    {
        return $this->now()->subSeconds(self::LINK_GRACE_SECONDS);
    }

    public function quietCutoff(): CarbonImmutable
    {
        return $this->now()->subSeconds(self::QUIET_GRACE_SECONDS);
    }
}
