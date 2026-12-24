<?php

declare(strict_types=1);

namespace App\Engine\Health\Commands\RecordHealth;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Events\HealthMeasured;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Health\Models\HealthPoint;
use Generator;

#[Handles(RecordHealthCommand::class)]
final readonly class RecordHealthHandler extends CommandHandler
{
    /**
     * Keeps each reading, deletes what is too old each time a new point starts, and says so once a minute.
     */
    public function handle(RecordHealthCommand $command): Generator
    {
        $isFirstOfMinute = HealthPoint::isFirstOfMinute();
        $points = array_map(self::keep(...), $command->readings);

        if (array_any($points, static fn (HealthPoint $point): bool => $point->wasRecentlyCreated)) {
            HealthPoint::deleteOld();
            HealthAlert::deleteOld();
        }

        if ($isFirstOfMinute) {
            yield new HealthMeasured();
        }
    }

    /**
     * Keeps the reading in its point, and has its alert follow it.
     */
    private static function keep(HealthReading $reading): HealthPoint
    {
        $point = HealthPoint::record($reading);

        self::followAlert($reading);

        return $point;
    }

    /**
     * Opens, shows or ends the alert of the measure, as its reading says.
     */
    private static function followAlert(HealthReading $reading): void
    {
        $open = HealthAlert::query()->forMeasure($reading->measure)->open()->option();

        if ($open->isEmpty() && $reading->isOverLimit()) {
            HealthAlert::openFor($reading->measure);

            return;
        }

        foreach ($open as $alert) {
            if ($reading->isOverLimit()) {
                $alert->showWhenDue();
            } else {
                $alert->end();
            }
        }
    }
}
