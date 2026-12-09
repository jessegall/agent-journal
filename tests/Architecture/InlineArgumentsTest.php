<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\InlineArgumentScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * No call takes an argument that works something out inline, a call over several lines or a call that builds a string
 * from several values: a private method named for what it answers takes its place.
 */
final class InlineArgumentsTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/InlineArguments';

    private const string FIX = 'Name each worked-out argument; php tools/refactoring/hoist-arguments.php --apply <paths> '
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
            array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found),
        );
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
