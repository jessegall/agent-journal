<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * The test methods an affected run takes, nearest to the change first, how many reached methods it left out, how
 * many steps out from the changed classes the reach went, and the architecture tests it takes whole beside them.
 *
 * @phpstan-type RankedTest array{file: string, class: string, methods: list<string>, step: int, connections: int}
 */
final readonly class AffectedTestSelection
{
    /**
     * The taken test files, relative to the project root and in rank order, each with its class and taken methods.
     *
     * @param  array<string, array{class: string, methods: list<string>}>  $testsByFile
     * @param  int  $leftOut
     * @param  int  $reach
     * @param  array<string, array{class: string, methods: list<string>}>  $architectureByFile  the architecture tests,
     *                                                                                          taken whole
     */
    public function __construct(
        public array $testsByFile,
        public int $leftOut,
        public int $reach,
        public array $architectureByFile = [],
    ) {}

    /**
     * The same selection with the architecture tests taken whole, outside the count of the nearest methods.
     *
     * @param  array<string, array{class: string, methods: list<string>}>  $architectureByFile
     * @return self
     */
    public function withArchitecture(array $architectureByFile): self
    {
        return new self($this->testsByFile, $this->leftOut, $this->reach, $architectureByFile);
    }

    /**
     * The first test methods of the ranked tests, up to the most given; a file only part of which fits gives its
     * first methods, and every method past the most counts as left out.
     *
     * @param  list<RankedTest>  $ranked
     * @param  int  $most
     * @param  int  $reach
     * @return self
     */
    public static function nearestOf(array $ranked, int $most, int $reach): self
    {
        $taken = [];
        $capacity = $most;
        $leftOut = 0;

        foreach ($ranked as $test) {
            $methods = array_slice($test['methods'], 0, max(0, $capacity));
            $leftOut += count($test['methods']) - count($methods);
            $capacity -= count($methods);

            if ($methods !== []) {
                $taken[$test['file']] = [
                    'class' => $test['class'],
                    'methods' => $methods,
                ];
            }
        }

        return new self($taken, $leftOut, $reach);
    }

    /**
     * @return int
     */
    public function methodCount(): int
    {
        return array_sum(array_map(fn (array $test) => count($test['methods']), $this->testsByFile));
    }

    /**
     * @return list<string>
     */
    public function testFiles(): array
    {
        return array_keys($this->testsByFile);
    }

    /**
     * The files the run takes: the nearest tests.
     *
     * @return list<string>
     */
    public function runFiles(): array
    {
        return [
            ...$this->testFiles(),
            ...array_keys($this->architectureByFile),
        ];
    }

    /**
     * A PHPUnit filter that runs exactly the taken methods, with any of their data sets, and every method of the
     * architecture tests: each class is named once, since a pattern naming every method grows past what PCRE compiles.
     */
    public function filter(): string
    {
        $names = [];

        foreach ($this->testsByFile as $test) {
            $methods = implode('|', array_map(fn (string $method) => preg_quote($method, '/'), $test['methods']));

            $names[] = preg_quote($test['class'], '/')."::(?:{$methods})(?: with data set .*)?";
        }

        foreach ($this->architectureByFile as $test) {
            $names[] = preg_quote($test['class'], '/').'::.+';
        }

        return '/^(?:'.implode('|', $names).')$/';
    }
}
