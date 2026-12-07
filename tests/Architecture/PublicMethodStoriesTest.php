<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\PublicMethodStoryScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A public method reads as a short story of named steps: it nests no function call in another, holds no more statements
 * than a story does, and builds no value from a spread of calls or a ternary choosing between calls.
 */
final class PublicMethodStoriesTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/PublicMethodStories';

    private const string BASELINE = 'tests/Architecture/Support/long-method-baseline.json';

    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_every_public_method_reads_as_a_short_story_of_named_steps(): void
    {
        $folders = [base_path('app'), ...glob(base_path('domain/*/src'), GLOB_ONLYDIR) ?: []];

        $faults = $this->faultsIn($folders);

        $this->assertNoResults(array_values(array_filter($faults, self::isShortMethodFault(...))));
        $this->assertSame(self::baselineAt(self::BASELINE), self::longMethodsAmong($faults));
    }

    public function test_the_baseline_of_long_methods_only_shrinks(): void
    {
        $message = 'A long public method was added to the baseline: name its steps as private methods.';

        $this->assertBaselineOnlyShrinks(self::BASELINE, $message);
    }

    public function test_a_nested_call_a_spread_call_a_ternary_between_calls_and_a_long_method_are_listed_and_a_story_and_private_steps_are_not(): void
    {
        $faults = $this->faultsIn([base_path(self::FIXTURE)]);
        preg_match_all('#PublicMethodStories/(\w+)\.php:(\d+)\t(\w+)#', implode("\n", $faults), $found, PREG_SET_ORDER);
        $locations = array_map($this->locationOf(...), $found);

        $this->assertSame([
            ['PropsReader', 18, 'nested'],
            ['PropsReader', 18, 'nested'],
            ['PropsReader', 23, 'selected'],
            ['PropsReader', 26, 'long'],
            ['PropsReader', 40, 'nestedLong'],
        ], $locations);
    }

    private static function isShortMethodFault(string $fault): bool
    {
        return ! str_ends_with($fault, PublicMethodStoryScan::LONG_METHOD);
    }

    /**
     * Each long method as "path method", counted.
     *
     * @param  list<string>  $faults
     * @return array<string, int>
     */
    private static function longMethodsAmong(array $faults): array
    {
        $long = array_diff($faults, array_filter($faults, self::isShortMethodFault(...)));
        $methods = array_map(self::methodOf(...), $long);
        sort($methods);

        return array_count_values($methods);
    }

    /**
     * The file and method of a fault, without its line, so a method that moves stays the same entry.
     */
    private static function methodOf(string $fault): string
    {
        return (string) preg_replace('#^(.+):\\d+\\t(\\w+): .*$#', '$1 $2', $fault);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ScanCache::findingsInFolders(new PublicMethodStoryScan(), $folders) as $path => $results) {
            foreach ($results as $result) {
                $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['method']}: {$result['fault']}";
            }
        }

        return $faults;
    }

    /**
     * The fixture class, line and method of one fault.
     *
     * @param  array<int, string>  $match
     * @return array{string, int, string}
     */
    private function locationOf(array $match): array
    {
        return [$match[1], (int) $match[2], $match[3]];
    }
}
