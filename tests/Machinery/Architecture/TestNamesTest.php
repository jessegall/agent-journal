<?php

declare(strict_types=1);

namespace Tests\Machinery\Architecture;

use App\Drivers\Contracts\DriverAdapterRegistry;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Support\EntryPoints\RouteEntryList;
use Tests\Architecture\Validators\TestNameValidator;
use Tests\Fixtures\TestNames\OrderedDispatchTest;
use Tests\Fixtures\TestNames\PostMessageTest;
use Tests\Fixtures\TestNames\WrongRouteTest;
use Tests\Support\RefreshHookDatabase;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\TimeLimits\TimeLimit;
use Tools\Refactoring\PHP\Tools\TestNamesAfterSubjects;
use Tests\Architecture\TestCase;

/**
 * Entry and machinery tests identify the class they exercise in both their class and file names.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every test file of the project.')]
final class TestNamesTest extends TestCase
{
    use RefreshHookDatabase;

    private const string FIXTURES = 'tests/Fixtures/TestNames';

    public function test_a_test_named_for_something_else_is_listed_and_a_well_named_one_passes(): void
    {
        $misnamed = $this->misnamedIn([base_path(self::FIXTURES)]);

        $this->assertSame(
            [OrderedDispatchTest::class, PostMessageTest::class, WrongRouteTest::class],
            array_values($misnamed),
        );
    }

    public function test_every_test_of_the_project_is_named_after_what_it_tests(): void
    {
        $this->assertNoResults(
            $this->misnamedIn(self::foldersWithTests()),
            ArchitectureTester::messageOf(TestNameValidator::class),
        );
    }

    public function test_the_tool_leaves_the_fixtures_with_nothing_to_find(): void
    {
        $tool = new TestNamesAfterSubjects(
            $this->app->make(RouteEntryList::class),
            $this->app->make(DriverAdapterRegistry::class),
        );

        $found = self::findingsAfterTool($tool, TestNameValidator::class, [self::FIXTURES]);

        $this->assertSame([], $found);
    }

    /**
     * @param  list<string>  $folders
     * @return array<string, string> full test names keyed by their file
     */
    private function misnamedIn(array $folders): array
    {
        $validator = TestNameValidator::forEntries(
            $this->app->make(RouteEntryList::class),
            $this->app->make(DriverAdapterRegistry::class),
        );

        return $validator->misnamed(ArchitectureTester::findingsByFile(TestNameValidator::class, $folders));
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
