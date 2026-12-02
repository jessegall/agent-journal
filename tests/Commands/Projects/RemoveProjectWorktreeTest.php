<?php

declare(strict_types=1);

namespace Tests\Commands\Projects;

use App\Projects\Commands\RemoveProject\RemoveProjectCommand;
use App\Projects\Commands\RemoveProjectWorktree\RemoveProjectWorktreeCommand;
use App\Projects\Enums\ProjectWorktreeStatus;
use App\Projects\Exceptions\ProjectFolderRefused;
use App\Projects\Models\Environment;
use App\Projects\Models\ProjectWorktree;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\TestCase;

/**
 * The owner removes an agent's worktree only while no session of the agent works in a project, and a project that
 * still keeps a worktree cannot be removed; the manager's own removal is proven against the agent daemon.
 */
#[TestsCommand(RemoveProjectWorktreeCommand::class)]
final class RemoveProjectWorktreeTest extends TestCase
{
    use CommitsHookRows;

    /**
     * Facts reach a stack once its change commits, so these tests commit and empty what they wrote.
     */
    private const array TABLES = ['agent_stacks', 'command_receipts'];

    public function test_a_worktree_of_an_agent_with_a_running_session_is_kept(): void
    {
        $folder = $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])->agent('Writer')
            ->readyFolder('orchard', 'Orchard');
        $tree = ProjectWorktree::create(
            $folder,
            Environment::findDefaultOf($folder->project_id)->id,
            $this->journal->agentCalled('Writer')->id,
        );

        $this->assertThrows(
            fn () => $this->journal->asOwner(new RemoveProjectWorktreeCommand($tree->id)),
            ProjectFolderRefused::class,
        );
        $this->assertThrows(
            fn () => $this->journal->asOwner(new RemoveProjectCommand($folder->project_id)),
            ProjectFolderRefused::class,
        );
        $this->assertSame(ProjectWorktreeStatus::Preparing, $tree->refresh()->status);
    }
}
