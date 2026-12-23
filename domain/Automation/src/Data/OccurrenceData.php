<?php

declare(strict_types=1);

namespace Domain\Automation\Data;

use App\Engine\Bus\Data\CauseData;
use App\Engine\Bus\Data\EventRouteData;
use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;

/**
 * One moment an automation may run for: the one key it has, its time, the version of the automation it was picked from
 * and what led to it.
 */
final class OccurrenceData extends JournalData
{
    /**
     * @param  string  $key
     * @param  CarbonImmutable  $scheduledAt
     * @param  int  $version
     * @param  Option<CauseData>  $cause  none for a time, and for what a person did
     */
    public function __construct(
        public readonly string $key,
        public readonly CarbonImmutable $scheduledAt,
        public readonly int $version,
        public readonly Option $cause = new None(),
    ) {}

    /**
     * The time an automation of the version was to run at.
     */
    public static function ofTime(CarbonImmutable $scheduledAt, int $version): self
    {
        $moment = $scheduledAt->utc()->toIso8601ZuluString();

        return new self("time:{$moment}", $scheduledAt, $version);
    }

    /**
     * What happened, for an automation of the version that waits for it.
     */
    public static function ofEvent(EventRouteData $route, int $version): self
    {
        return new self($route->key, $route->happenedAt, $version, $route->cause);
    }

    /**
     * The same moment as the end of the chain that led to it, which has one key however long it goes on.
     */
    public function asEndOf(CauseData $cause): self
    {
        return new self("chain:{$cause->root}", $this->scheduledAt, $this->version, $this->cause);
    }
}
