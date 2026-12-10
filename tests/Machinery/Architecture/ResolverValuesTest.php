<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ResolverValueScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A resolver resolves a value and never wraps it: the #[Resolver] attribute reads the prop type the property's type
 * names (InertiaLazy, MergeProp, OnceProp and the like) and wraps the value itself (owner 52592, 52593, 52596, 52672).
 */
final class ResolverValuesTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_no_resolver_wraps_its_value(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $this->assertNoResults($this->faultsIn($folders), 'Let the attribute send it: ');
    }

    public function test_a_wrapping_resolver_and_a_bare_lazy_property_are_listed(): void
    {
        $faults = $this->faultsIn([base_path('tests/Fixtures/ResolverValues')]);
        $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

        $this->assertSame([
            'tests/Fixtures/ResolverValues/NotePages.php:17',
            'tests/Fixtures/ResolverValues/NotePages.php:19',
            'tests/Fixtures/ResolverValues/NotePages.php:35',
            'tests/Fixtures/ResolverValues/NotePages.php:42',
        ], $locations);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(ResolverValueScan::class, $folders) as $path => $results) {
            $file = str_replace(base_path().'/', '', $path);

            foreach ($results as $result) {
                $faults[] = "{$file}:{$result['line']}\t{$result['fault']}";
            }
        }

        sort($faults);

        return $faults;
    }
}
