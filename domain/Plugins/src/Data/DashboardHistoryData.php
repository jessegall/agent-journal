<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;

/**
 * The numbers a dashboard keeps over time, each by its name with one value a day, the oldest day first.
 */
final class DashboardHistoryData extends JournalData
{
    /**
     * How many days of a number are kept.
     */
    private const int DAYS_LIMIT = 100;

    /**
     * @param  array<string, array<string, float|int>>  $numbers  by name and day
     */
    public function __construct(public readonly array $numbers) {}

    /**
     * The same with the numbers of a dashboard that is made now. A second one on a day takes the place of the first, and a
     * name no dashboard gave for as many days as are kept goes.
     *
     * @param  array<string, float|int>  $given  by name
     * @return self
     */
    public function extendedWith(array $given): self
    {
        $today = CarbonImmutable::now()->toDateString();
        $oldestDay = CarbonImmutable::now()->subDays(self::DAYS_LIMIT)->toDateString();
        $numbers = array_filter($this->numbers, static fn (array $days): bool => array_key_last($days) > $oldestDay);

        foreach ($given as $name => $number) {
            $days = [
                ...$this->daysOf($name),
                $today => $number,
            ];

            $numbers[$name] = array_slice($days, -self::DAYS_LIMIT, preserve_keys: true);
        }

        return self::from(['numbers' => $numbers]);
    }

    /**
     * The days of a number with its value, the oldest first; empty for one no dashboard gave.
     *
     * @param  string  $name
     * @return array<string, float|int>
     */
    public function daysOf(string $name): array
    {
        return Option::fromArraysValue($this->numbers, $name)->getOrElse([]);
    }
}
