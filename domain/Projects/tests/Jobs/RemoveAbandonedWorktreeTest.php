<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectStorageStatus;
use Domain\Projects\Jobs\DeleteProjectVolume;
use Domain\Projects\Jobs\RemoveAbandonedWorktree;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Tests\Support\SeedsStorage;
use Illuminate\Support\Facades\Bus;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(RemoveAbandonedWorktree::class)]
final class RemoveAbandonedWorktreeTest extends EngineTestCase
{
    use SeedsStorage;

    public function test_a_worktree_goes_when_it_holds_nothing_but_files_that_may_be_lost(): void
    {
        $worktree = $this->worktreeHolding("loose lingering.txt\n");
        $checkout = $worktree->firstUnsharedCheckout()->get()->asResource();

        $this->runJob(RemoveAbandonedWorktree::of($checkout, ['lingering.txt']));

        $this->assertSame(ProjectStorageStatus::Deleting, $worktree->fresh()->status);
        Bus::assertDispatchedTimes(DeleteProjectVolume::class);
    }

    #[TestWith(["loose lingering.txt\nloose notes.txt\n"], 'another loose file')]
    #[TestWith(["unmerged abc123 Work\n"], 'a commit that is merged nowhere')]
    public function test_a_worktree_with_something_new_stays_unless_it_goes_by_force(string $state): void
    {
        $worktree = $this->worktreeHolding($state);
        $checkout = $worktree->firstUnsharedCheckout()->get()->asResource();

        $this->runJob(RemoveAbandonedWorktree::of($checkout, ['lingering.txt']));

        $this->assertSame(ProjectStorageStatus::Ready, $worktree->fresh()->status);
        Bus::assertNotDispatched(DeleteProjectVolume::class);

        $this->runJob(RemoveAbandonedWorktree::byForce($checkout));

        $this->assertSame(ProjectStorageStatus::Deleting, $worktree->fresh()->status);
    }

    /**
     * A ready worktree whose state the Docker of the agents reads as the lines, with its contents.
     */
    private function worktreeHolding(string $state): ProjectStorage
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $worktree = $this->readyCopy($project, $docker, FolderMode::Worktree);

        $docker->output = 'fingerprint of-the-files';
        $docker->containerOutputs[count($docker->startedContainers)] = "{$state}fingerprint of-the-files";

        return $worktree;
    }

    private function runJob(RemoveAbandonedWorktree $job): void
    {
        Bus::fake([DeleteProjectVolume::class]);

        $this->app->call($job->handle(...));
    }
}
