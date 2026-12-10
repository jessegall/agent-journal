<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Projects\Commands\RemoveProject\RemoveProjectCommand;
use App\Deprecated\Projects\Commands\RemoveProjectWorktree\RemoveProjectWorktreeCommand;
use App\Deprecated\Projects\Enums\ProjectWorktreeStatus;
use App\Deprecated\Projects\Exceptions\ProjectFolderRefused;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\TestCase;

/**
 * The owner removes an agent's worktree only while no session of the agent works in a project, and a project that
 * still keeps a worktree cannot be removed; the manager's own removal is proven against the agent daemon.
 */
#[TestsCommand(RemoveProjectWorktreeCommand::class)]
final class RemoveProjectWorktreeTest extends TestCase
{
    use CommitsHookRecords;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts'];

    public function test_a_worktree_of_an_agent_with_a_running_session_is_kept(): void
    {
        $folder = $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])->agent('Writer')
            ->readyFolder('orchard', 'Orchard');
        $tree = $this->journal->agentCalled('Writer')->createProjectWorktree($folder);

        $this->assertThrows(
            fn () => $this->journal->asOwner(new RemoveProjectWorktreeCommand($folder->project_id, $tree->id)),
            ProjectFolderRefused::class,
        );
        $this->assertThrows(
            fn () => $this->journal->asOwner(new RemoveProjectCommand($folder->project_id)),
            ProjectFolderRefused::class,
        );
        $this->assertSame(ProjectWorktreeStatus::Preparing, $tree->refresh()->status);
    }
}
