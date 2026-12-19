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
     * The nearest ranked tests up to the method limit; a test is taken whole or cut at the limit.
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

            if ($capacity <= 0) {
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

    /**
     * The PHPUnit name filters that select exactly the run's test methods, as few as fit: each stays within the length
     * PCRE compiles, since a filter that fails to compile matches no test at all.
     *
     * @param  int  $mostLength  the longest filter, in characters
     * @return list<string>
     */
    public function filters(int $mostLength = 12000): array
    {
        $patterns = [
            ...array_merge([], ...array_map(self::methodPatternsOf(...), $this->tests)),
            ...array_map(self::classPatternOf(...), array_values($this->alwaysRun)),
        ];

        $groups = [];
        $group = [];

        foreach (array_unique($patterns) as $pattern) {
            $isFull = $group !== [] && strlen(implode('|', [...$group, $pattern])) + 2 > $mostLength;

            if ($isFull) {
                $groups[] = $group;

                $group = [];
            }

            $group[] = $pattern;
        }

        if ($group !== []) {
            $groups[] = $group;
        }

        return array_map(static fn (array $found): string => '('.implode('|', $found).')', $groups);
    }

    /**
     * A pattern for each test method of the class, matching that method alone, with each of its data sets.
     *
     * @param  RankedTest  $test
     * @return list<string>
     */
    private static function methodPatternsOf(RankedTest $test): array
    {
        $class = preg_quote($test->class, '~');

        return array_map(
            static fn (string $method): string => $class.'::'.preg_quote($method, '~').'\b',
            $test->methods,
        );
    }

    /**
     * A pattern for every test of the class a file declares, for a test that always runs.
     */
    private static function classPatternOf(FileSummary $facts): string
    {
        return preg_quote($facts->declares[0] ?? '', '~').'::';
    }
}
