<?php

declare(strict_types=1);

namespace Tests\Deprecated\Commands\Projects;

use App\Deprecated\Projects\Commands\QueueWorktreeRemovals\QueueWorktreeRemovalsCommand;
use App\Deprecated\Projects\Jobs\RemoveProjectCheckout;
use Illuminate\Support\Facades\Bus;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\TestCase;

/**
 * Each worktree waiting to be removed gets its removal queued; a worktree that is not being removed gets none.
 */
#[TestsCommand(QueueWorktreeRemovalsCommand::class)]
final class QueueWorktreeRemovalsTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_a_worktree_being_removed_is_queued_and_a_ready_one_is_not(): void
    {
        $folder = $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])
            ->agent('Writer')->readyFolder('orchard', 'Orchard');
        $removing = $this->journal->agentCalled('Writer')->createProjectWorktree($folder);
        $removing->startRemoving();
        Bus::fake([RemoveProjectCheckout::class]);

        $this->journal->asSystem(new QueueWorktreeRemovalsCommand());

        Bus::assertDispatched(RemoveProjectCheckout::class, 1);
        Bus::assertDispatched(
            RemoveProjectCheckout::class,
            fn (RemoveProjectCheckout $job) => $job->projectId === $folder->project_id && $job->treeId === $removing->id,
        );
    }

    public function test_nothing_is_queued_while_no_worktree_is_being_removed(): void
    {
        $folder = $this->journal->owner()->exportFolders(['orchard' => '/srv/orchard'])
            ->agent('Writer')->readyFolder('orchard', 'Orchard');
        $this->journal->agentCalled('Writer')->createProjectWorktree($folder);
        Bus::fake([RemoveProjectCheckout::class]);

        $this->journal->asSystem(new QueueWorktreeRemovalsCommand());

        Bus::assertNotDispatched(RemoveProjectCheckout::class);
    }
}
