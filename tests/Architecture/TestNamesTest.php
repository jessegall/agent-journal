<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Tests\Architecture\Support\TestNames;
use Tests\Fixtures\TestNames\OrderedDispatchTest;
use Tests\Fixtures\TestNames\PostMessageTest;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * Every test is named after the class it tests: an entry test after its command, state, read, middleware or tool, a
 * machinery test starting with the engine class it proves.
 */
#[TimeLimit(seconds: 20, reason: 'It parses every test file of the project.')]
final class TestNamesTest extends TestCase
{
    public function test_a_test_named_for_something_else_is_listed_and_a_well_named_one_passes(): void
    {
        $this->assertSame(
            [OrderedDispatchTest::class, PostMessageTest::class],
            TestNames::misnamedIn([base_path('tests/Fixtures/TestNames')]),
        );
    }

    public function test_every_test_of_the_project_is_named_after_what_it_tests(): void
    {
        $this->assertNoResults(TestNames::misnamedIn(self::foldersWithTests()));
    }

    /**
     * @return list<string>
     */
    private static function foldersWithTests(): array
    {
        $coreFolders = glob(base_path('tests/*'), GLOB_ONLYDIR) ?: [];
        $domainFolders = glob(base_path('domain/*/tests/*'), GLOB_ONLYDIR) ?: [];
        $folders = [...$coreFolders, ...$domainFolders];

        return array_values(array_filter($folders, self::holdsTests(...)));
    }

    private static function holdsTests(string $folder): bool
    {
        return ! in_array(basename($folder), ['Fixtures', 'Support'], true);
    }
}
