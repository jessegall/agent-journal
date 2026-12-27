<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Dto;

use Domain\Plugins\Dto\ProjectFolders;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProjectFolders::class)]
final class ProjectFoldersTest extends EngineTestCase
{
    private const array PATHS = [
        'app/User.php',
        'app/tests/UserTest.php',
        'application/Other.php',
        'packages/shop/src/cart.go',
        'packages/shop/src/cart_test.go',
        'web/list.test.ts',
        'web/list.ts',
        'README.md',
    ];

    public function test_a_folder_holds_all_that_lies_in_it_and_nothing_that_only_starts_with_its_name(): void
    {
        $folders = new ProjectFolders(['app', 'packages/*/src'], ['**/tests', '**/*_test.go']);

        $this->assertSame(['app/User.php', 'packages/shop/src/cart.go'], $folders->pathsToCheck(self::PATHS));
    }

    public function test_without_checked_folders_the_whole_project_counts_but_what_is_left_out(): void
    {
        $folders = new ProjectFolders([], ['app/', 'packages', '**/*.test.ts']);

        $this->assertSame(['application/Other.php', 'web/list.ts', 'README.md'], $folders->pathsToCheck(self::PATHS));
    }

    public function test_a_dot_is_the_project_itself(): void
    {
        $folders = new ProjectFolders(['.'], ['**/tests', 'app', 'application', 'packages', 'web']);

        $this->assertSame(['README.md'], $folders->pathsToCheck(self::PATHS));
    }

    public function test_they_take_the_place_of_those_in_a_settings_file_and_leave_its_other_settings(): void
    {
        $written = new ProjectFolders(['src'], [])->writtenIn('{"paths": ["app"], "disable": {"sins": ["A"]}}');

        $this->assertSame(
            ['paths' => ['src'], 'disable' => ['sins' => ['A']], 'exclude' => []],
            json_decode($written, true),
        );
    }

    #[TestWith(['Usage: detect-folders'])]
    #[TestWith(['{"paths": ["app"]}'])]
    #[TestWith(['[]'])]
    public function test_anything_but_both_lists_is_no_answer(string $printed): void
    {
        $this->assertTrue(ProjectFolders::fromPrinted($printed)->isEmpty());
    }
}
