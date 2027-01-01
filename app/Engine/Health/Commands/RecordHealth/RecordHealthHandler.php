<?php

declare(strict_types=1);

namespace App\Engine\Health\Commands\RecordHealth;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Events\HealthMeasured;
use App\Engine\Health\Models\AgentActivity;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Health\Models\HealthPoint;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Generator;

#[Handles(RecordHealthCommand::class)]
final readonly class RecordHealthHandler extends CommandHandler
{
    /**
     * Keeps each reading, deletes what is too old each time a new point starts, and says so once a minute.
     */
    public function handle(RecordHealthCommand $command): Generator
    {
        if ($command->readings === []) {
            return;
        }

        $newest = HealthPoint::newestByMeasure();
        $isFirstOfMinute = ! array_any($newest, static fn (HealthPoint $point): bool => $point->isOfThisMinute());

        $points = array_map(
            static fn (HealthReading $reading): HealthPoint => HealthPoint::of(
                $reading,
                Option::fromArraysValue($newest, $reading->measure->value),
            ),
            $command->readings,
        );

        HealthPoint::keepAll($points);

        $alerts = HealthAlert::openByMeasure();

        foreach ($command->readings as $reading) {
            self::followAlert($reading, Option::fromArraysValue($alerts, $reading->measure->value));
        }

        if (array_any($points, static fn (HealthPoint $point): bool => ! $point->exists)) {
            HealthPoint::deleteOld();
            HealthAlert::deleteOld();
            AgentActivity::deleteOld();
        }

        if ($isFirstOfMinute) {
            yield new HealthMeasured();
        }
    }

    /**
     * Opens, shows or ends the alert of the measure, as its reading says.
     *
     * @param  HealthReading  $reading
     * @param  Option<HealthAlert>  $open
     */
    private static function followAlert(HealthReading $reading, Option $open = new None()): void
    {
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
