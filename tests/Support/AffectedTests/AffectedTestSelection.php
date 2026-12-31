<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

/**
 * The tests an affected run takes: the nearest reached test methods up to a limit and the tests it always runs.
 */
final readonly class AffectedTestSelection
{
    /**
     * @param  list<RankedTest>  $tests  the reached tests the run takes, nearest first, cut at the method limit
     * @param  int  $leftOut  the reached test methods past the limit
     * @param  int  $farthestStep  the farthest ring the walk read
     * @param  array<string, FileSummary>  $alwaysRun  the test files every affected run takes whole
     * @param  array<string, TrailStep>  $trail  how the walk reached each file, by file
     */
    private function __construct(
        public array $tests = [],
        public int $leftOut = 0,
        public int $farthestStep = 0,
        public array $alwaysRun = [],
        public array $trail = [],
    ) {}

    /**
     * The nearest ranked tests up to the method limit; a test is taken whole or cut at the limit, one of the frontend
     * whole or not at all.
     *
     * @param  list<RankedTest>  $ranked  nearest first
     * @param  int  $mostMethods
     * @param  int  $farthestStep
     * @return self
     */
    public static function nearestOf(array $ranked, int $mostMethods, int $farthestStep): self
    {
        $taken = [];
        $count = 0;
        $leftOut = 0;

        foreach ($ranked as $test) {
            $capacity = $mostMethods - $count;

            $isTooLong = $test->isOfFrontend() && count($test->methods) > $capacity;

            if ($capacity <= 0 || $isTooLong) {
                $leftOut += count($test->methods);

                continue;
            }

            $methods = array_slice($test->methods, 0, $capacity);
            $leftOut += count($test->methods) - count($methods);
            $count += count($methods);

            $taken[] = new RankedTest($test->file, $test->class, $methods, $test->step, $test->connections);
        }

        return new self(tests: $taken, leftOut: $leftOut, farthestStep: $farthestStep);
    }

    /**
     * This selection with the test files every affected run takes whole.
     *
     * @param  array<string, FileSummary>  $alwaysRun
     * @return self
     */
    public function withAlwaysRun(array $alwaysRun): self
    {
        return new self($this->tests, $this->leftOut, $this->farthestStep, $alwaysRun, $this->trail);
    }

    /**
     * This selection with the record of how the walk reached each file.
     *
     * @param  array<string, TrailStep>  $trail
     * @return self
     */
    public function withTrail(array $trail): self
    {
        return new self($this->tests, $this->leftOut, $this->farthestStep, $this->alwaysRun, $trail);
    }

    /**
     * The steps of the trail that lead to the tests the run takes, from the changed files outwards.
     *
     * @return list<TrailStep>
     */
    public function trailToTests(): array
    {
        $wanted = [];
        $queue = array_map(fn (RankedTest $test): string => $test->file, $this->tests);

        while ($queue !== []) {
            $file = array_shift($queue);

            if (isset($wanted[$file]) || ! isset($this->trail[$file])) {
                continue;
            }

            $wanted[$file] = $this->trail[$file];

            array_push($queue, ...$this->trail[$file]->from);
        }

        $steps = array_values($wanted);

        usort($steps, fn (TrailStep $first, TrailStep $second): int => [$first->step, $first->file] <=> [
            $second->step,
            $second->file,
        ]);

        return $steps;
    }

    /**
     * The files of PHPUnit among those the run takes.
     *
     * @return list<string>
     */
    public function phpFiles(): array
    {
        return array_values(array_filter($this->files(), str_ends_with(?, '.php')));
    }

    /**
     * The test files the run takes, always-run ones included, sorted.
     *
     * @return list<string>
     */
    public function files(): array
    {
        $files = [
            ...array_map(fn (RankedTest $test): string => $test->file, $this->tests),
            ...array_keys($this->alwaysRun),
        ];

        sort($files);

        return array_values(array_unique($files));
    }

    /**
     * The test method count the run takes from the reached tests.
     */
    public function methodCount(): int
    {
        return array_sum(array_map(fn (RankedTest $test): int => count($test->methods), $this->tests));
    }
}
