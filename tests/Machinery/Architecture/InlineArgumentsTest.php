<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\InlineArgumentScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\HoistArguments;
use Tests\Architecture\TestCase;

/**
 * No call takes an argument that works something out inline, a call over several lines or a call that builds a string
 * from several values: a private method named for what it answers takes its place.
 */
final class InlineArgumentsTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/InlineArguments';

    private const string FIX = 'Name each worked-out argument; php tools/refactor hoist-arguments --apply [--in=<folders>] '
        .'moves most into named variables:';

    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_call_takes_an_argument_that_works_something_out_inline(): void
    {
        $faults = $this->faultsIn([base_path('app'), ...DomainFileReader::domainCode()]);

        $this->assertNoResults($faults, self::FIX."\n".implode("\n", $faults));
    }

    public function test_a_spread_call_a_built_string_a_call_in_a_spread_call_and_an_unwrapped_returned_new_are_listed_and_the_allowed_shapes_are_not(): void
    {
        preg_match_all('#InlineArguments/(\w+)\.php:(\d+)\t#', implode("\n", $this->faultsIn([base_path(self::FIXTURE)])), $found, PREG_SET_ORDER);

        $actual = array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found);
        $this->assertSame(
            [
                'CopyService:16',
                'CopyService:24',
                'CopyService:29',
                'CopyService:35',
                'CopyService:69',
                'CopyService:77',
                'StartedState:33',
                'StartedState:38',
                'StartedState:48',
            ],
            $actual,
        );
    }

    public function test_the_tool_leaves_only_the_unwrapped_news_it_does_not_hoist(): void
    {
        $found = self::findingsAfterTool(new HoistArguments(), InlineArgumentScan::class, [self::FIXTURE]);

        $unwrapped = array_filter(array_column($found, 'fault'), fn (string $fault) => str_starts_with($fault, 'a new with'));

        $this->assertCount(count($found), $unwrapped);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(InlineArgumentScan::class, $folders) as $path => $results) {
            // The shell rule tables are data written as calls: a method per rule would only scatter the table.
            if (str_contains($path, '/app/Shell/Rules/BuiltIn/')) {
                continue;
            }

            foreach ($results as $result) {
                $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
            }
        }

        return $faults;
    }
}
