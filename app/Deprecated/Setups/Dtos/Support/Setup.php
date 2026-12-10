<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Dtos\Support;

use App\Deprecated\Http\Pages\PageObject;
use App\Deprecated\Setups\Exceptions\SetupUndeclared;
use App\Deprecated\Setups\Dtos\Support\SetupStep;

/**
 * A setup the journal offers the owner: its key, its title and its steps in order, the first where a run starts.
 *
 * @deprecated
 */
final readonly class Setup
{
    /**
     * @param  non-empty-list<SetupStep>  $steps
     */
    public function __construct(
        public string $key,
        public string $title,
        public array $steps,
    ) {}

    public function firstStep(): SetupStep
    {
        return $this->steps[0];
    }

    /**
     * @throws SetupUndeclared when the setup has no such step
     */
    public function step(string $key): SetupStep
    {
        foreach ($this->steps as $step) {
            if (self::isRequestedStep($step, $key)) {
                return $step;
            }
        }

        throw SetupUndeclared::step($this->key, $key);
    }

    /**
     * The page class a step shows.
     *
     * @return class-string<PageObject>
     *
     * @throws SetupUndeclared when the setup has no such step
     */
    public function pageOf(string $stepKey): string
    {
        return $this->step($stepKey)->page;
    }

    /**
     * The step's place in the setup, counted from one.
     */
    public function positionOf(string $key): int
    {
        $keys = array_map(static fn (SetupStep $step): string => $step->key, $this->steps);

        return (int) array_search($key, $keys, true) + 1;
    }

    /**
     * How many stages the setup counts its steps in; none when no step names one.
     */
    public function stageCount(): int
    {
        $stages = array_map(static fn (SetupStep $step): int => (int) $step->stage, $this->steps);

        return max($stages);
    }

    private static function isRequestedStep(SetupStep $step, string $key): bool
    {
        return $step->key === $key;
    }
}
