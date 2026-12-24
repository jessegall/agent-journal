<?php

declare(strict_types=1);

namespace App\Engine\Health\Gauges;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Data\EndedLeftCommandData;
use App\Engine\Shell\LeftCommandHistory;
use Illuminate\Support\Collection;
use Override;

/**
 * Reads how many programs were left in the containers of agents in the last hour, though no command that runs used them.
 * The journal ends such a program by itself; that many of them come back says that something leaves them there.
 */
final readonly class LeftCommandGauge implements HealthGauge
{
    /**
     * How many programs may be left in an hour.
     */
    private const int LIMIT = 10;

    /**
     * How many programs a reading names.
     */
    private const int NAMED_LIMIT = 3;

    public function __construct(private LeftCommandHistory $left) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        $commands = collect($this->left->all());

        $causes = $commands
            ->groupBy(static fn (EndedLeftCommandData $command): string => "{$command->name} {$command->agent}")
            ->sortByDesc->count()
            ->take(self::NAMED_LIMIT)
            ->map(self::causeOf(...))
            ->values()
            ->all();

        return new Some(new HealthReading(HealthMeasure::LeftCommands, $commands->count(), self::LIMIT, $causes));
    }

    /**
     * The program one agent left, with how often and where it was left last.
     *
     * @param  Collection<int, EndedLeftCommandData>  $commands
     * @return HealthCauseData
     */
    private static function causeOf(Collection $commands): HealthCauseData
    {
        $newest = $commands->reverse()->firstOrFail();
        $count = (string) $commands->count();
        $href = new Some(route('settings.system-log'));

        return HealthCauseData::of($newest->name, $count, [
            __('core.engine.health.fact.agent') => $newest->agent,
            __('core.engine.health.fact.container') => $newest->container,
        ], $href);
    }
}
