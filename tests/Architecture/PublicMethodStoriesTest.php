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

    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_every_public_method_reads_as_a_short_story_of_named_steps(): void
    {
        $folders = [base_path('app'), ...glob(base_path('domain/*/src'), GLOB_ONLYDIR) ?: []];

        $this->assertNoResults($this->faultsIn($folders));
    }

    public function test_a_nested_call_a_spread_call_a_ternary_between_calls_and_a_long_method_are_listed_and_a_story_and_private_steps_are_not(): void
    {
        $faults = $this->faultsIn([base_path(self::FIXTURE)]);
        preg_match_all('#PublicMethodStories/(\w+)\.php:(\d+)\t(\w+)#', implode("\n", $faults), $found, PREG_SET_ORDER);
        $locations = array_map($this->locationOf(...), $found);

        $this->assertSame([
            ['PropsReader', 18, 'nested'],
            ['PropsReader', 18, 'nested'],
            ['PropsReader', 23, 'chosen'],
            ['PropsReader', 26, 'long'],
        ], $locations);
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
