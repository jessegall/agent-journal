<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Data\JournalData;
use Carbon\CarbonImmutable;
use Domain\Automation\Enums\RunCause;

/**
 * One moment an automation may run for: the one key it has, its time, the version of the automation it was
 * picked from, and what set it off.
 */
final class OccurrenceData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly CarbonImmutable $scheduledAt,
        public readonly int $version,
        public readonly RunCause $cause,
    ) {}

    /**
     * The time an automation of the version was to run at.
     */
    public static function ofTime(CarbonImmutable $scheduledAt, int $version): self
    {
        $moment = $scheduledAt->utc()->toIso8601ZuluString();

        return new self("time:{$moment}", $scheduledAt, $version, RunCause::Time);
    }

    /**
     * The request of a user to run now, one for each key.
     */
    public static function ofRequest(string $requestKey, int $version): self
    {
        return new self("now:{$requestKey}", CarbonImmutable::now(), $version, RunCause::RunNow);
    }
}
