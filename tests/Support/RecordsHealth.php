<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Engine\Health\Commands\RecordHealth\RecordHealthCommand;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Models\HealthAlert;

/**
 * Has the journal measure what a test names, so an alert opens, shows and ends as it does on a real machine.
 */
trait RecordsHealth
{
    /**
     * Keeps one reading of the measure, whose limit is 100.
     */
    private function measure(HealthMeasure $measure, float $value, HealthCauseData ...$causes): void
    {
        $this->dispatch(new RecordHealthCommand([new HealthReading($measure, $value, 100, array_values($causes))]));
    }

    /**
     * Keeps the measure over its limit for long enough that its alert shows.
     */
    private function showAlert(HealthMeasure $measure, float $value = 120, HealthCauseData ...$causes): HealthAlert
    {
        $this->measure($measure, $value, ...$causes);
        $this->travel(20)->seconds();
        $this->measure($measure, $value, ...$causes);

        return HealthAlert::query()->forMeasure($measure)->open()->sole();
    }
}
