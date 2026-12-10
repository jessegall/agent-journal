<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\ListItemScan;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tests\Architecture\TestCase;

/**
 * A list holds list items: a property that holds a list of *ListItemData is named items, or <subject>Items when a page has
 * several lists, and its resolver is named <subject>ItemsResolver.
 */
final class ListItemsTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_every_list_of_list_items_is_named_for_its_items(): void
    {
        $folders = [base_path('app'), ...DomainFileReader::domainCode()];

        $this->assertNoResults($this->faultsIn($folders), 'Name it for its items: ');
    }

    public function test_a_record_name_and_a_resolver_not_named_for_items_are_listed(): void
    {
        $faults = $this->faultsIn([base_path('tests/Fixtures/ListItems')]);
        $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

        $this->assertSame([
            'tests/Fixtures/ListItems/NoteLists.php:15',
            'tests/Fixtures/ListItems/NoteLists.php:17',
        ], $locations);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ArchitectureTester::findingsInFolders(ListItemScan::class, $folders) as $path => $results) {
            $file = str_replace(base_path().'/', '', $path);

            foreach ($results as $result) {
                $faults[] = "{$file}:{$result['line']}\t{$result['fault']}";
            }
        }

        sort($faults);

        return $faults;
    }
}
