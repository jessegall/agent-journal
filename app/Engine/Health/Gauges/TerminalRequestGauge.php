<?php

declare(strict_types=1);

namespace App\Engine\Health\Gauges;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\ActorIds;
use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Enums\HealthUnit;
use App\Engine\Health\TerminalRequestCounter;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Override;

/**
 * Reads how many requests a minute the busiest terminal makes.
 */
final readonly class TerminalRequestGauge implements HealthGauge
{
    /**
     * How many requests a minute one terminal may make.
     */
    private const int LIMIT = 60;

    /**
     * How many terminals a reading names.
     */
    private const int NAMED_LIMIT = 3;

    public function __construct(
        private TerminalRequestCounter $counter,
        private DriverRunStore $runs,
        private ActorNameReader $names,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $counts = $this->counter->requestsOf($this->runs->findMany(DriverRunFilters::all()->open(), new ActorIds()));

        arsort($counts);

        $busiest = array_slice($counts, 0, self::NAMED_LIMIT);

        $highest = max([0, ...array_values($busiest)]);
        $ids = array_keys($busiest);
        $names = $this->busiestNames($ids);
        $causes = [];

        foreach ($busiest as $actorId => $count) {
            $name = $names[$actorId];
            $value = HealthUnit::PerMinute->write($count);

            $causes[] = HealthCauseData::of($name, $value);
        }

        return new Some(new HealthReading(HealthMeasure::TerminalRequests, $highest, self::LIMIT, $causes));
    }

    /**
     * The names of the busiest actors.
     *
     * @param  list<string>  $ids
     * @return array<string, string>
     */
    private function busiestNames(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $this->names->namesOrGone($ids);
    }
}
