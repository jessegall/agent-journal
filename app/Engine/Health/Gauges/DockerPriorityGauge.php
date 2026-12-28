<?php

declare(strict_types=1);

namespace App\Engine\Health\Gauges;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\Option;
use App\Engine\Updates\DockerMemoryFolder;
use Override;

/**
 * Reads whether Docker stands behind the other programs of the machine, as the script outside Docker found it.
 */
final readonly class DockerPriorityGauge implements HealthGauge
{
    /**
     * How many rounds in a row that may be: Docker can be put back for a moment without harm.
     */
    private const int LIMIT = 2;

    public function __construct(private DockerMemoryFolder $folder) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        return $this->folder->lowPriorityRounds()->map(self::readingOf(...));
    }

    /**
     * The rounds, with what puts it right once there are too many.
     */
    private static function readingOf(int $rounds): HealthReading
    {
        $cause = HealthCauseData::of(__('core.engine.health.cause.docker'), __('core.engine.health.cause.low_priority'), [
            __('core.engine.health.fact.repair') => __('core.engine.health.fact.reopen_docker'),
        ]);

        $causes = $rounds > 0 ? [$cause] : [];

        return new HealthReading(HealthMeasure::DockerPriority, $rounds, self::LIMIT, $causes);
    }
}
