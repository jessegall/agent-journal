<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;

/**
 * One moment an automation may run for: the one key it has, its time, and the version of the automation it was
 * picked from.
 */
final class OccurrenceData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly CarbonImmutable $scheduledAt,
        public readonly int $version,
    ) {}

    /**
     * The time an automation of the version was to run at.
     */
    public static function ofTime(CarbonImmutable $scheduledAt, int $version): self
    {
        $moment = $scheduledAt->utc()->toIso8601ZuluString();

        return new self("time:{$moment}", $scheduledAt, $version);
    }
}
