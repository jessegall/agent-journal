<?php

declare(strict_types=1);

namespace Domain\Problems\Support;

use App\Installation\Dtos\InstallationProblemSnapshot;
use Carbon\CarbonImmutable;

/**
 * What one scan reads once and hands to every check: its time and the updater's snapshot.
 *
 * @deprecated
 */
final readonly class ProblemScanContext
{
    /**
     * @param  string  $scannedAt  the scan's frozen time in ISO 8601, so the command that carries it holds plain text
     */
    public function __construct(
        public string $scannedAt,
        public InstallationProblemSnapshot $installation,
    ) {}

    public static function at(CarbonImmutable $now, InstallationProblemSnapshot $installation): self
    {
        return new self($now->toIso8601ZuluString('microsecond'), $installation);
    }

    /**
     * The scan's frozen time, the same for every subject it reconciles.
     */
    public function now(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->scannedAt);
    }
}
