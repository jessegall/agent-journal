<?php

declare(strict_types=1);

namespace App\Engine\Health\Gauges;

use App\Engine\Health\Contracts\HealthGauge;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\Option;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\StoppedService;
use Override;

/**
 * Reads which services of the journal stopped on their own and still stand still, each with why it stopped.
 */
final readonly class StoppedServiceGauge implements HealthGauge
{
    /**
     * No service may stand still.
     */
    private const int LIMIT = 0;

    public function __construct(private UpdateFolder $folder) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(): Option
    {
        return Option::when($this->folder->isReporting(), $this->reading(...));
    }

    /**
     * The services that stand still.
     */
    private function reading(): HealthReading
    {
        $down = array_filter(
            $this->folder->stoppedServices(),
            static fn (StoppedService $service): bool => $service->isDown(),
        );

        $causes = array_values(array_map(self::causeOf(...), $down));

        return new HealthReading(HealthMeasure::StoppedServices, count($down), self::LIMIT, $causes);
    }

    /**
     * The service with why it stopped.
     */
    private static function causeOf(StoppedService $service): HealthCauseData
    {
        return HealthCauseData::of($service->service, $service->reason());
    }
}
