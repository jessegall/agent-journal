<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\TernaryWorkScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\NameTernaries;
use Tests\Architecture\TestCase;

/**
 * No ternary does work in a branch: a private method named for the value returns one branch early from an if and
 * then returns the other.
 */
final class TernaryWorkTest extends TestCase
{
    private const string FIX = 'Name each ternary as a private method; php tools/refactor name-ternaries --list=<file of "<file>:<line> [<name>]" lines> --apply moves most:';

    private const string FIXTURE = 'tests/Fixtures/TernaryWork';

    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_ternary_does_work_in_a_branch(): void
    {
        $faults = $this->faultsIn([base_path('app'), ...DomainFileReader::domainCode()]);

        $this->assertNoResults($faults, self::FIX."\n".implode("\n", $faults));
    }

    public function test_a_ternary_with_a_call_in_one_branch_is_listed_and_plain_ones_and_a_named_method_are_not(): void
    {
        preg_match_all('#TernaryWork/(\w+)\.php:(\d+)\t#', implode("\n", $this->faultsIn([base_path(self::FIXTURE)])), $found, PREG_SET_ORDER);

        $actual = array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found);
        $this->assertSame(
            ['InboxService:16', 'InboxService:21', 'InboxService:35'],
            $actual,
        );
    }

    public function test_the_tool_leaves_the_ternary_whose_value_type_the_tree_cannot_tell(): void
    {
        $file = self::FIXTURE.'/InboxService.php';
        $tool = NameTernaries::fromArguments(["{$file}:16 shownLabel", "{$file}:21 shownTarget", "{$file}:35 inboxMessage"]);

        $found = self::findingsAfterTool($tool, TernaryWorkScan::class, [self::FIXTURE]);

        $this->assertSame([
            ['line' => 16, 'fault' => 'a ternary doing work in a branch: name it as a private method that returns early'],
        ], $found);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(TernaryWorkScan::class, $folders) as $path => $results) {
            foreach ($results as $result) {
                $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
            }
        }

        return $faults;
    }
}
