<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

use PHPUnit\Event\Facade;
use PHPUnit\Framework\TestCase;
use PHPUnit\Metadata\Api\DataProvider;

/**
 * The tests an affected run takes, up to a limit. A method that runs with several sets of data counts as often as it
 * runs; PHPUnit's own reader of those sets names them here, without a PHPUnit started for a list.
 */
final readonly class ListedTests
{
    /**
     * @param  list<string>  $patterns  a pattern for each test of PHPUnit, nearest first
     * @param  list<string>  $frontendFiles  the files of tests of the frontend, nearest first
     * @param  int  $count  how many tests the run takes, those of the frontend included
     * @param  int  $leftOut  the listed tests past the limit
     */
    private function __construct(
        public array $patterns,
        public array $frontendFiles,
        public int $count,
        public int $leftOut,
    ) {}

    /**
     * The nearest tests of the selection up to the limit.
     *
     * @param  AffectedTestSelection  $selection
     * @param  int  $mostTests
     * @return self
     */
    public static function nearestOf(AffectedTestSelection $selection, int $mostTests): self
    {
        $patterns = [];
        $frontendFiles = [];
        $count = 0;
        $leftOut = 0;

        foreach ($selection->tests as $test) {
            $found = $test->isOfFrontend() ? [] : self::patternsOfAll($test);
            $size = $test->isOfFrontend() ? count($test->methods) : count($found);
            $room = max(0, $mostTests - $count);
            $taken = $test->isOfFrontend() && $size > $room ? 0 : min($size, $room);

            if ($test->isOfFrontend() && $taken > 0) {
                $frontendFiles[] = $test->file;
            }

            array_push($patterns, ...array_slice($found, 0, $taken));

            $count += $taken;
            $leftOut += $size - $taken;
        }

        return new self($patterns, $frontendFiles, $count, $leftOut);
    }

    /**
     * The PHPUnit name filters that select exactly these tests, each with how many it selects.
     *
     * @return array<string, int>
     */
    public function countsByFilter(): array
    {
        return NameFilters::counted($this->patterns);
    }

    /**
     * The patterns of every method of a test.
     *
     * @param  RankedTest  $test
     * @return list<string>
     */
    private static function patternsOfAll(RankedTest $test): array
    {
        return array_merge([], ...array_map(self::patternsOf($test->class, ?), $test->methods));
    }

    /**
     * A pattern for each time the method runs: once for each of its sets of data, or once without any.
     *
     * @param  class-string<TestCase>  $class
     * @param  non-empty-string  $method
     * @return list<string>
     */
    private static function patternsOf(string $class, string $method): array
    {
        $sets = array_keys(new DataProvider(Facade::emitter())->providedData($class, $method) ?? []);
        $suffixes = $sets === [] ? [''] : array_map(self::suffixOf(...), $sets);

        return array_map(
            static fn (string $suffix): string => preg_quote("{$class}::{$method}{$suffix}", '~').'$',
            $suffixes,
        );
    }

    /**
     * What PHPUnit puts behind the name of a test for a set of data: its number, or its name in quotes.
     */
    private static function suffixOf(int|string $set): string
    {
        return is_int($set) ? " with data set #{$set}" : " with data set \"{$set}\"";
    }
}
