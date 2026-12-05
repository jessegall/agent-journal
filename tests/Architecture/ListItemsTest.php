<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\ListItemScan;
use Tests\Support\ScanCache\ScanCache;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * A list holds list items: a property that holds a list of *ListItemData is named items, or <subject>Items when a page has
 * several lists, and its resolver is named <subject>ItemsResolver (owner 52625, 52626, 52627).
 */
final class ListItemsTest extends TestCase
{
    #[TimeLimit(seconds: 15, reason: 'It parses every PHP file of app and the domains.')]
    public function test_every_list_of_list_items_is_named_for_its_items(): void
    {
        $folders = [base_path('app'), ...glob(base_path('domain/*/src'), GLOB_ONLYDIR) ?: []];

        $this->assertNoResults($this->faultsIn($folders), 'Name it for its items: ');
    }

    public function test_a_record_name_and_a_resolver_not_named_for_items_are_listed(): void
    {
        $faults = $this->faultsIn([base_path('tests/Fixtures/ListItems')]);
        $locations = array_map(fn (string $fault) => explode("\t", $fault)[0], $faults);

        $this->assertSame([
            'tests/Fixtures/ListItems/NoteLists.php:13',
            'tests/Fixtures/ListItems/NoteLists.php:15',
        ], $locations);
    }

    /**
     * @param  list<string>  $folders
     * @return list<string>
     */
    private function faultsIn(array $folders): array
    {
        $faults = [];

        foreach (ScanCache::findingsInFolders(new ListItemScan(), $folders) as $path => $results) {
            $file = str_replace(base_path().'/', '', $path);

            foreach ($results as $result) {
                $faults[] = "{$file}:{$result['line']}\t{$result['fault']}";
            }
        }

        sort($faults);

        return $faults;
    }
}
