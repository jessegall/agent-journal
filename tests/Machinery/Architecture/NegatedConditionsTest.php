<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\NegatedConditionScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * No condition is negated where it can be written plainly: a comparison takes its opposite operator, and an && or
 * || has the negation moved inside, each side negated and the operator swapped.
 */
final class NegatedConditionsTest extends TestCase
{
    private const string FIXTURE = 'tests/Fixtures/NegatedConditions';

    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_comparison_or_and_or_is_negated(): void
    {
        $this->assertNoResults($this->faultsIn([base_path('app'), ...DomainFileReader::domainCode()]));
    }

    public function test_a_negated_comparison_and_a_negated_and_are_listed_and_plain_conditions_are_not(): void
    {
        preg_match_all('#NegatedConditions/(\w+)\.php:(\d+)\t#', implode("\n", $this->faultsIn([base_path(self::FIXTURE)])), $found, PREG_SET_ORDER);

        $actual = array_map(fn (array $match) => "{$match[1]}:{$match[2]}", $found);
        $this->assertSame(
            ['BookcaseValidator:14', 'BookcaseValidator:19'],
            $actual,
        );
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(NegatedConditionScan::class, $folders) as $path => $results) {
            foreach ($results as $result) {
                $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
            }
        }

        return $faults;
    }
}
