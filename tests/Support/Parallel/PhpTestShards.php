<?php

declare(strict_types=1);

namespace Tests\Support\Parallel;

use RuntimeException;
use SimpleXMLElement;

/**
 * Partitions the PHP suite without splitting files, and checks that every selected case appears once.
 */
final readonly class PhpTestShards
{
    public const int PARTS = 5;

    /**
     * The planned files and cases in each part, with unmeasured files together once timing history exists.
     *
     * @param  array<string, list<string>>  $files
     * @param  array<string, float|int>  $times
     * @return list<array<string, list<string>>>
     */
    public static function plan(array $files, array $times): array
    {
        $parts = array_fill(0, self::PARTS, []);
        $weights = [];
        $hasHistory = array_intersect_key($times, array_flip(array_merge([], ...array_values($files)))) !== [];
        $measuredParts = $hasHistory ? self::PARTS - 1 : self::PARTS;
        $loads = array_fill(0, $measuredParts, 0.0);

        foreach ($files as $file => $ids) {
            if ($hasHistory && array_diff_key(array_flip($ids), $times) !== []) {
                $parts[self::PARTS - 1][$file] = $ids;

                continue;
            }

            $weights[$file] = $hasHistory
                ? array_sum(array_intersect_key($times, array_flip($ids)))
                : count($ids);
        }

        ksort($weights);
        arsort($weights, SORT_NUMERIC);

        foreach ($weights as $file => $weight) {
            $part = array_search(min($loads), $loads, true);
            $parts[$part][$file] = $files[$file];
            $loads[$part] += $weight;
        }

        $planned = [];

        foreach ($parts as $part) {
            array_push($planned, ...array_merge([], ...array_values($part)));
        }

        self::assertCases(array_merge([], ...array_values($files)), $planned);

        return $parts;
    }

    /**
     * Refuses missing, duplicate or unexpected tests, even when the totals agree.
     *
     * @param  list<string>  $expected
     * @param  list<string>  $actual
     */
    public static function assertCases(array $expected, array $actual): void
    {
        $missing = array_diff($expected, $actual);
        $unexpected = array_diff($actual, $expected);
        $duplicates = array_filter(array_count_values($actual), static fn (int $count): bool => $count > 1);

        if ($missing !== [] || $unexpected !== [] || $duplicates !== []) {
            $missingNames = implode(', ', array_slice($missing, 0, 5));
            $unexpectedNames = implode(', ', array_slice($unexpected, 0, 5));
            $duplicateNames = implode(', ', array_slice(array_keys($duplicates), 0, 5));

            throw new RuntimeException(
                "PHP test selection differs. Missing: {$missingNames}. Unexpected: {$unexpectedNames}. "
                ."Duplicates: {$duplicateNames}.",
            );
        }
    }

    /**
     * Reads exact test IDs, including provider cases, from PHPUnit's inventory.
     *
     * @return array<string, list<string>>
     */
    public static function inventory(string $path, string $root): array
    {
        $files = [];
        $inventory = self::xml($path);
        $inventory->registerXPathNamespace('phpunit', 'https://xml.phpunit.de/testSuite');

        foreach ($inventory->xpath('/phpunit:testSuite/phpunit:tests//phpunit:testMethod') ?: [] as $test) {
            [$parent] = $test->xpath('..');
            $file = self::relativeFile((string) $parent['file'], $root);
            $files[$file][] = (string) $test['id'];
        }

        foreach ($inventory->xpath('/phpunit:testSuite/phpunit:tests/phpunit:phpt') ?: [] as $test) {
            $file = self::relativeFile((string) $test['file'], $root);
            $files[$file][] = $file;
        }

        if ($files === []) {
            throw new RuntimeException('PHPUnit listed no tests.');
        }

        return $files;
    }

    /**
     * Proves that the recorded cases match the plan and returns their measured seconds.
     *
     * @param  list<string>  $expected
     * @return array<string, float>
     */
    public static function timings(string $path, array $expected, string $root): array
    {
        $ids = [];
        $times = [];

        foreach (self::xml($path)->xpath('//testcase') ?: [] as $test) {
            $id = self::idOf($test, $root);
            $ids[] = $id;
            $times[$id] = max(0.001, (float) $test['time']);
        }

        self::assertCases($expected, $ids);

        return $times;
    }

    /**
     * Converts a JUnit case to the matching ID from the PHPUnit inventory.
     */
    private static function idOf(SimpleXMLElement $test, string $root): string
    {
        if (! isset($test['class'])) {
            return self::relativeFile((string) $test['file'], $root);
        }

        [$method, $dataset] = [...explode(' with data set ', (string) $test['name'], 2), ''];
        $id = (string) $test['class'].'::'.$method;

        if ($dataset === '') {
            return $id;
        }

        $name = str_starts_with($dataset, '#') ? substr($dataset, 1) : substr($dataset, 1, -1);

        return "{$id}#{$name}";
    }

    /**
     * Identifies a test file in any checkout of the project.
     */
    private static function relativeFile(string $file, string $root): string
    {
        if (! str_starts_with($file, $root.'/')) {
            throw new RuntimeException("PHPUnit listed a test outside the checkout: {$file}");
        }

        return substr($file, strlen($root) + 1);
    }

    /**
     * Opens a PHPUnit report, refusing a missing or invalid document.
     */
    private static function xml(string $path): SimpleXMLElement
    {
        $xml = simplexml_load_file($path, options: LIBXML_NONET);

        if ($xml === false) {
            throw new RuntimeException("Could not read the PHPUnit report at {$path}.");
        }

        return $xml;
    }
}
