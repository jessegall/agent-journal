<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Hours;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * What the hooks of one sort took together in a stretch of hours.
 */
final readonly class HookHourSum
{
    /**
     * @param  string  $driver
     * @param  string  $hookType
     * @param  string  $toolType
     * @param  array<string, int>  $values  the sum of each column, and the largest answer
     */
    public function __construct(
        public string $driver,
        public string $hookType,
        public string $toolType,
        private array $values,
    ) {}

    /**
     * The sum of the column.
     */
    public function valueOf(string $column): int
    {
        return Option::fromArraysValue($this->values, $column)->getOrElse(0);
    }

    /**
     * The whole milliseconds of the column for each one counted in another; zero without any.
     */
    public function averageOf(string $column, string $countColumn = 'hooks'): int
    {
        $count = $this->valueOf($countColumn);

        if ($count === 0) {
            return 0;
        }

        return (int) round($this->valueOf($column) / $count);
    }

    /**
     * The limit of the step in which the share of the times is reached, such as 0.5 for the middle one; none without any
     * time.
     *
     * @param  string  $name
     * @param  float  $share
     * @return Option<string>
     */
    public function stepAt(string $name, float $share): Option
    {
        $steps = [...HookHourLog::STEPS, HookHourLog::LONGEST_STEP];
        $counts = array_map(fn (int|string $step): int => $this->valueOf("{$name}_{$step}"), $steps);
        $wanted = array_sum($counts) * $share;
        $passed = 0;

        foreach ($steps as $index => $step) {
            $passed += $counts[$index];

            if ($passed > 0 && $passed >= $wanted) {
                return new Some($this->nameOf($step));
            }
        }

        return new None();
    }

    /**
     * The step as it is printed: its limit, or that it is over the last one.
     */
    private function nameOf(int|string $step): string
    {
        if ($step === HookHourLog::LONGEST_STEP) {
            return '>'.array_last(HookHourLog::STEPS);
        }

        return "<{$step}";
    }
}
