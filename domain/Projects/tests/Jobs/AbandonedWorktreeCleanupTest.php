<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Jobs\AbandonedWorktreeCleanup;
use Domain\Projects\Jobs\RemoveAbandonedWorktree;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AbandonedWorktreeCleanup::class)]
final class AbandonedWorktreeCleanupTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_the_worktree_of_a_deleted_agent_is_removed_once_its_work_is_merged(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        [$agent, $checkout] = $this->hostWithCopy($project, $docker, FolderMode::Worktree);

        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new()));

        $docker->output = "unmerged abc123 Work\n";
        $this->runJob();
        Bus::assertNotDispatched(RemoveAbandonedWorktree::class);

        $docker->output = '';
        $this->runJob();

        Bus::assertDispatched(
            RemoveAbandonedWorktree::class,
            static fn (RemoveAbandonedWorktree $job): bool => $job->storageId === $checkout->storage_id,
        );
    }

    public function test_the_worktree_of_an_agent_that_is_still_there_stays(): void
    {
        $this->actor();

        $project = $this->readyProject();

        $this->hostWithCopy($project, $this->agentsDocker(), FolderMode::Worktree);
        $this->runJob();

        Bus::assertNotDispatched(RemoveAbandonedWorktree::class);
    }

    public function test_a_separate_copy_of_a_deleted_agent_stays(): void
    {
        $this->actor();

        $project = $this->readyProject();
        [$agent] = $this->hostWithCopy($project, $this->agentsDocker(), FolderMode::SeparateCopy);

        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new()));
        $this->runJob();

        Bus::assertNotDispatched(RemoveAbandonedWorktree::class);
    }

    private function runJob(): void
    {
        Bus::fake([RemoveAbandonedWorktree::class]);

        $this->app->call(new AbandonedWorktreeCleanup()->handle(...));
    }
}
