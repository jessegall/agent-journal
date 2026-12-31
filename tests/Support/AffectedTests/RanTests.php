<?php

declare(strict_types=1);

namespace Tests\Support\AffectedTests;

/**
 * How many tests a run of PHPUnit came to, from the report it writes at its end. A run that ended early wrote none.
 */
final readonly class RanTests
{
    /**
     * Where phpunit.xml has PHPUnit write its report.
     */
    public const string REPORT = 'storage/logs/test-durations.xml';

    /**
     * The files with tests in the report of the frontend, 0 without a whole one.
     */
    public static function countFilesIn(string $report): int
    {
        return count(self::numbersIn($report));
    }

    /**
     * The tests in the report, 0 without a whole one.
     */
    public static function countIn(string $report): int
    {
        return array_sum(self::numbersIn($report));
    }

    /**
     * The number of tests of each suite at the top of the report that has any.
     *
     * @param  string  $report
     * @return list<int>
     */
    private static function numbersIn(string $report): array
    {
        $document = is_file($report) ? @simplexml_load_string((string) file_get_contents($report)) : false;

        if ($document === false) {
            return [];
        }

        return array_values(array_filter(array_map(intval(...), $document->xpath('/testsuites/testsuite/@tests') ?: [])));
    }
}
