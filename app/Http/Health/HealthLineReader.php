<?php

declare(strict_types=1);

namespace App\Http\Health;

use App\Engine\Health\Models\HealthPoint;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Reads how the measures went in the last hours, as a value for each five minutes, the newest last. The hours before the
 * journal measured, and those it was off, have none.
 */
final readonly class HealthLineReader
{
    /**
     * How many steps of five minutes a line has.
     */
    private const int STEPS = HealthPoint::HOURS_KEPT * 60 / HealthPoint::MINUTES;

    /**
     * The points of every measure, by the measure.
     *
     * @return array<string, Collection<int, HealthPoint>>
     */
    public function read(): array
    {
        return HealthPoint::query()->startedSince(self::start())->inOrder()->orderBy('id')->inParts()->collect()
            ->groupBy(static fn (HealthPoint $point): string => $point->measure->value)
            ->all();
    }

    /**
     * The highest value in each step, and in the last one how it is now.
     *
     * @param  Collection<int, HealthPoint>  $points
     * @return list<float|null>
     */
    public function valuesOf(Collection $points): array
    {
        $start = self::start();
        $values = [];

        foreach ($points as $point) {
            $step = self::stepOf($point, $start);

            $values[$step] = $step === self::STEPS - 1 ? $point->value : $point->peak;
        }

        return self::eachStep($values);
    }

    /**
     * The part of the journal itself in each step; nothing at all for a measure without one.
     *
     * @param  Collection<int, HealthPoint>  $points
     * @return list<float|null>
     */
    public function sharesOf(Collection $points): array
    {
        $start = self::start();
        $shares = [];

        foreach ($points as $point) {
            foreach ($point->journal_share as $share) {
                $shares[self::stepOf($point, $start)] = (float) $share;
            }
        }

        if ($shares === []) {
            return [];
        }

        return self::eachStep($shares);
    }

    /**
     * The value of each step, with nothing where there is none.
     *
     * @param  array<int, float>  $values
     * @return list<float|null>
     */
    private static function eachStep(array $values): array
    {
        return array_values(array_replace(array_fill(0, self::STEPS, null), $values));
    }

    /**
     * The step the point stands in, of a line that starts then.
     */
    private static function stepOf(HealthPoint $point, CarbonImmutable $start): int
    {
        return (int) ($start->diffInMinutes($point->starts_at) / HealthPoint::MINUTES);
    }

    /**
     * When the first step starts.
     */
    private static function start(): CarbonImmutable
    {
        return HealthPoint::startOfNow()->subMinutes((self::STEPS - 1) * HealthPoint::MINUTES);
    }
}
