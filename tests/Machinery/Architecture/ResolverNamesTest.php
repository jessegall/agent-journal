<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ResolverNameScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A resolver that fills one property of a page is named for what it fills, the property's type or its name; one that
 * fills more than one property is shared and named for what they share.
 */
final class ResolverNamesTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_every_resolver_is_named_for_what_it_fills(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $this->assertNoResults($this->faultsIn($folders), 'Rename the resolver for what it fills: ');
    }

    public function test_a_misnamed_resolver_is_listed_and_a_fitting_or_shared_one_is_not(): void
    {
        $faults = $this->faultsIn([base_path('tests/Fixtures/ResolverNames')]);
        $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

        $this->assertSame(['tests/Fixtures/ResolverNames/Http/Pages/NotePages.php:17'], $locations);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $uses = [];

        foreach (ArchitectureTester::findingsInFolders(ResolverNameScan::class, $folders) as $path => $results) {
            foreach ($results as $result) {
                $uses[$result['resolver']][] = [str_replace(base_path().'/', '', $path), $result];
            }
        }

        $faults = [];

        foreach ($uses as $resolver => $locations) {
            $isShared = count($locations) > 1;

            foreach ($locations as [$path, $result]) {
                if (! $result['fits'] && ! $isShared) {
                    $faults[] = "{$path}:{$result['line']}\t{$resolver} fills it: name it {$result['expected']}";
                }
            }
        }

        return $faults;
    }
}
