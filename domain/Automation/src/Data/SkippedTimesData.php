<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;

/**
 * Times an automation did not run for: how many, and the first and the last of them.
 */
final class SkippedTimesData extends JournalData
{
    public function __construct(
        public readonly int $times,
        public readonly CarbonImmutable $scheduledAt,
        public readonly CarbonImmutable $scheduledUntil,
    ) {}

    /**
     * What the times in their order come down to; there is at least one.
     *
     * @param  non-empty-list<CarbonImmutable>  $times
     * @return self
     */
    public static function ofTimes(array $times): self
    {
        return new self(count($times), array_first($times), array_last($times));
    }
}
