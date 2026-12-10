<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\EagerPageValueScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * Every page prop that holds more than a scalar is lazy (ClosureLazy or an Inertia prop type), so a partial reload
 * never works out a prop it does not send; only a string, number, boolean or null may be plain.
 */
final class LazyPageObjectsTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_every_page_value_beyond_a_scalar_is_lazy(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $this->assertNoResults($this->faultsIn($folders));
    }

    public function test_a_plain_object_a_plain_lazy_a_plain_list_and_a_promoted_object_are_listed(): void
    {
        $faults = $this->faultsIn([base_path('tests/Fixtures/LazyPageObjects')]);
        $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);
        sort($locations);

        $this->assertSame([
            'tests/Fixtures/LazyPageObjects/NotePage.php:18',
            'tests/Fixtures/LazyPageObjects/NotePage.php:22',
            'tests/Fixtures/LazyPageObjects/NotePage.php:26',
            'tests/Fixtures/LazyPageObjects/NotePage.php:50',
        ], $locations);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(EagerPageValueScan::class, $folders) as $path => $results) {
            foreach ($results as $result) {
                $faults[] = str_replace(base_path().'/', '', $path).":{$result['line']}\t{$result['fault']}";
            }
        }

        return $faults;
    }
}
