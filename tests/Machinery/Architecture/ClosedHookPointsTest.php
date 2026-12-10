<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ClosedHookPointScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * An abstract method never returns an enum: an abstract class is there to be extended by any domain or plugin, and a
 * subclass that says what it is by picking an enum case picks from a closed list nobody can add to.
 */
final class ClosedHookPointsTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_abstract_method_returns_an_enum(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $this->assertNoResults($this->faultsIn($folders), 'Let each subclass say it itself: ');
    }

    public function test_an_abstract_method_returning_an_enum_is_listed_and_an_interface_parameter_and_a_concrete_method_are_not(): void
    {
        $faults = $this->faultsIn([base_path('tests/Fixtures/ClosedHookPoints')]);
        $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);
        sort($locations);

        $this->assertSame([
            'tests/Fixtures/ClosedHookPoints/NotePages.php:9',
        ], $locations);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(ClosedHookPointScan::class, $folders) as $path => $results) {
            foreach ($results as $result) {
                $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
            }
        }

        return $faults;
    }
}
