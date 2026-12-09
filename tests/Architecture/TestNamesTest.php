<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Drivers\Contracts\DriverAdapterRegistry;
use Tests\Architecture\Support\EntryPoints\RouteEntryList;
use Tests\Architecture\Support\TestNameScan;
use Tests\Fixtures\TestNames\OrderedDispatchTest;
use Tests\Fixtures\TestNames\PostMessageTest;
use Tests\Fixtures\TestNames\WrongRouteTest;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Entry and machinery tests identify the class they exercise in both their class and file names.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every test file of the project.')]
final class TestNamesTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_test_named_for_something_else_is_listed_and_a_well_named_one_passes(): void
    {
        $this->assertSame(
            [OrderedDispatchTest::class, PostMessageTest::class, WrongRouteTest::class],
            array_values($this->names()->misnamedIn([base_path('tests/Fixtures/TestNames')])),
        );
    }

    public function test_every_test_of_the_project_is_named_after_what_it_tests(): void
    {
        $this->assertNoResults($this->names()->misnamedIn(self::foldersWithTests()));
    }

    private function names(): TestNameScan
    {
        return TestNameScan::forEntries(
            $this->app->make(RouteEntryList::class),
            $this->app->make(DriverAdapterRegistry::class),
        );
    }

    /**
     * @return list<string>
     */
    private static function foldersWithTests(): array
    {
        $coreFolders = DomainFileReader::foldersMatching(base_path('tests/*'));
        $domainFolders = DomainFileReader::foldersMatching(base_path('domain/*/tests/*'));
        $folders = [...$coreFolders, ...$domainFolders];

        return array_values(array_filter($folders, self::holdsTests(...)));
    }

    private static function holdsTests(string $folder): bool
    {
        return ! in_array(basename($folder), ['Fixtures', 'Support'], true);
    }
}
