<?php

declare(strict_types=1);

namespace Tests\Unit\Files;

use App\Support\Files\Dtos\RelativeWorkspacePath;
use App\Support\Files\Exceptions\WorkspacePathRefused;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A folder inside a workspace stays inside it: an agent's worktree lies under the project's .journal folder by its
 * environment and agent ids, and a folder that would leave the workspace is refused before any host is asked.
 */
final class RelativeWorkspacePathTest extends TestCase
{
    public function test_an_agents_worktree_lies_under_the_projects_journal_folder(): void
    {
        $worktree = RelativeWorkspacePath::agentWorktree('01JENV', '01JAGENT');

        $this->assertSame(
            ['.journal/worktrees/01JENV/01JAGENT', '/srv/shop/.journal/worktrees/01JENV/01JAGENT'],
            [$worktree->path, $worktree->under('/srv/shop')],
        );
    }

    #[DataProvider('foldersOutside')]
    public function test_a_folder_that_leaves_its_workspace_is_refused(string $path): void
    {
        $this->expectException(WorkspacePathRefused::class);

        RelativeWorkspacePath::ofRegistration($path);
    }

    public function test_an_id_that_is_not_one_plain_part_is_refused(): void
    {
        $this->expectException(WorkspacePathRefused::class);

        RelativeWorkspacePath::agentWorktree('01JENV', '../01JAGENT');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function foldersOutside(): array
    {
        return [
            'empty' => [''],
            'absolute' => ['/etc'],
            'a step up' => ['../other'],
            'a step up inside' => ['project/../../other'],
            'a doubled slash' => ['project//work'],
            'a current part' => ['./project'],
        ];
    }
}
