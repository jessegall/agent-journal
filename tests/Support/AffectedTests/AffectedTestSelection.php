<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

/**
 * The tests an affected run takes: the nearest reached test methods up to a limit and the tests it always runs, or the
 * full suite when the change touches a file every test depends on.
 */
final readonly class AffectedTestSelection
{
    /**
     * @param  bool  $isFull  whether the change requests the full suite
     * @param  list<string>  $globalFiles  the changed files every test depends on
     * @param  list<RankedTest>  $tests  the reached tests the run takes, nearest first, cut at the method limit
     * @param  int  $leftOut  the reached test methods past the limit
     * @param  int  $farthestStep  the farthest ring the walk read
     * @param  array<string, FileSummary>  $alwaysRun  the test files every affected run takes whole
     * @param  array<string, TrailStep>  $trail  how the walk reached each file, by file
     */
    private function __construct(
        public bool $isFull,
        public array $globalFiles = [],
        public array $tests = [],
        public int $leftOut = 0,
        public int $farthestStep = 0,
        public array $alwaysRun = [],
        public array $trail = [],
    ) {}

    /**
     * The full suite, for a change to files every test depends on.
     *
     * @param  list<string>  $globalFiles
     */
    public static function fullSuite(array $globalFiles): self
    {
        return new self(isFull: true, globalFiles: $globalFiles);
    }

    /**
     * The nearest ranked tests up to the method limit; a test is taken whole or cut at the limit.
     *
     * @param  list<RankedTest>  $ranked  nearest first
     */
    public static function nearestOf(array $ranked, int $mostMethods, int $farthestStep): self
    {
        $taken = [];
        $count = 0;
        $leftOut = 0;

        foreach ($ranked as $test) {
            $capacity = $mostMethods - $count;

            if ($capacity <= 0) {
                $leftOut += count($test->methods);

                continue;
            }

            $methods = array_slice($test->methods, 0, $capacity);
            $leftOut += count($test->methods) - count($methods);
            $count += count($methods);
            $taken[] = new RankedTest($test->file, $test->class, $methods, $test->step, $test->connections);
        }

        return new self(isFull: false, tests: $taken, leftOut: $leftOut, farthestStep: $farthestStep);
    }

    /**
     * This selection with the test files every affected run takes whole.
     *
     * @param  array<string, FileSummary>  $alwaysRun
     */
    public function withAlwaysRun(array $alwaysRun): self
    {
        return new self(
            $this->isFull,
            $this->globalFiles,
            $this->tests,
            $this->leftOut,
            $this->farthestStep,
            $alwaysRun,
            $this->trail,
        );
    }

    /**
     * This selection with the record of how the walk reached each file.
     *
     * @param  array<string, TrailStep>  $trail
     */
    public function withTrail(array $trail): self
    {
        return new self(
            $this->isFull,
            $this->globalFiles,
            $this->tests,
            $this->leftOut,
            $this->farthestStep,
            $this->alwaysRun,
            $trail,
        );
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
        usort($steps, fn (TrailStep $first, TrailStep $second): int => [$first->step, $first->file] <=> [$second->step, $second->file]);

        return $steps;
    }

    /**
     * The test files the run takes, always-run ones included, sorted.
     *
     * @return list<string>
     */
    public function files(): array
    {
        $files = [...array_map(fn (RankedTest $test): string => $test->file, $this->tests), ...array_keys($this->alwaysRun)];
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

    /**
     * The PHPUnit name filter that selects the run's tests, cut to whole classes when the per-method one outgrows the
     * length PCRE compiles, since a filter that fails to compile matches no test at all.
     *
     * @param  int  $mostLength  the longest per-method filter, in characters
     */
    public function filter(int $mostLength = 12000): string
    {
        $always = array_map(fn (FileSummary $facts): string => preg_quote($facts->declares[0] ?? '', '~').'::', array_values($this->alwaysRun));
        $perMethod = array_map(
            fn (RankedTest $test): string => preg_quote($test->class, '~').'::('.implode('|', array_map(fn (string $method): string => preg_quote($method, '~'), $test->methods)).')$',
            $this->tests,
        );
        $patterns = [...$perMethod, ...$always];

        if ($patterns !== [] && strlen(implode('|', $patterns)) > $mostLength) {
            $patterns = [...array_map(fn (RankedTest $test): string => preg_quote($test->class, '~').'::', $this->tests), ...$always];
        }

        return $patterns === [] ? '' : '('.implode('|', array_unique($patterns)).')';
    }
}
