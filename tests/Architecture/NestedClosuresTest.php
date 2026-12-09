<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\NestedClosureScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * No closure is kept in a local variable and no closure holds another: each is a private method, passed on as a
 * first-class callable where a callable is needed.
 */
final class NestedClosuresTest extends TestCase
{
    private const string FIX = 'Name each closure as a private method; php tools/refactoring/name-closures.php --apply moves most:';

    private const string FIXTURE = 'tests/Fixtures/NestedClosures';

    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_closure_of_the_project_is_kept_nested_or_a_looping_side_of_a_condition(): void
    {
        $faults = $this->faultsIn([base_path('app'), ...DomainFileReader::domainCode()]);

        $this->assertNoResults($faults, self::FIX."\n".implode("\n", $faults));
    }

    public function test_a_kept_a_nested_and_a_looping_closure_are_listed_and_a_method_passed_on_and_one_level_are_not(): void
    {
        preg_match_all('#NestedClosures/(\w+)\.php:(\d+)\t#', implode("\n", $this->faultsIn([base_path(self::FIXTURE)])), $found, PREG_SET_ORDER);

        $this->assertSame(
            ['GrammarService:19', 'GrammarService:26', 'GrammarService:31'],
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

        foreach (ArchitectureTester::findingsInFolders(NestedClosureScan::class, $folders) as $path => $results) {
            foreach ($results as $result) {
                $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
            }
        }

        sort($faults);

        return $faults;
    }
}
