<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ReadTimeTypeTestScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * What a registry holds is checked when it is registered, so a wrong entry fails at boot: no loop over registered
 * entries skips the ones of the wrong type when it reads them.
 */
final class RegisteredTypesCheckedTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_loop_skips_entries_of_the_wrong_type_when_it_reads_them(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $this->assertNoResults($this->skipsIn($folders), 'Check the type where the entry is registered: ');
    }

    public function test_a_loop_that_skips_class_names_of_the_wrong_type_is_listed_and_one_that_skips_on_a_value_or_an_object_is_not(): void
    {
        $this->assertSame(['tests/Fixtures/RegisteredTypesChecked/TabReader.php:20'], $this->skipsIn([base_path('tests/Fixtures/RegisteredTypesChecked')]));
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function skipsIn(array $folders): array
    {
        $locations = [];

        foreach (ArchitectureTester::findingsInFolders(ReadTimeTypeTestScan::class, $folders) as $path => $results) {
            foreach ($results as $result) {
                $locations[] = str_replace(base_path().'/', '', $path).":{$result['line']}";
            }
        }

        return $locations;
    }
}
