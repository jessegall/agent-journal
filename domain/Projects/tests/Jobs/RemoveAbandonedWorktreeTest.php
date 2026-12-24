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
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(RemoveAbandonedWorktree::class)]
final class RemoveAbandonedWorktreeTest extends EngineTestCase
{
    use SeedsStorage;

    #[TestWith(["fingerprint of-nothing"], 'nothing changed')]
    #[TestWith(["ignored 40 vendor/autoload.php\nfingerprint of-the-vendors"], 'only files Git ignores')]
    public function test_a_worktree_without_files_of_its_own_is_deleted(string $contents): void
    {
        $worktree = $this->worktreeHolding($contents);

        $this->runJob($worktree);

        $this->assertSame(ProjectStorageStatus::Deleting, $worktree->fresh()->status);
        Bus::assertDispatchedTimes(DeleteProjectVolume::class);
    }

    #[TestWith(["new 12 notes.txt\nfingerprint of-the-notes"], 'a new file')]
    #[TestWith(["changed 0 README.md\nfingerprint of-the-readme"], 'a changed file')]
    #[TestWith(["staged 0 README.md\nfingerprint of-the-readme"], 'a staged file')]
    public function test_a_worktree_with_a_file_no_commit_has_stays(string $contents): void
    {
        $worktree = $this->worktreeHolding($contents);

        $this->runJob($worktree);

        $this->assertSame(ProjectStorageStatus::Ready, $worktree->fresh()->status);
        Bus::assertNotDispatched(DeleteProjectVolume::class);
    }

    /**
     * A ready worktree in which the Docker of the agents reads the contents.
     */
    private function worktreeHolding(string $contents): ProjectStorage
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $worktree = $this->readyCopy($project, $docker, FolderMode::Worktree);

        $docker->output = $contents;

        return $worktree;
    }

    private function runJob(ProjectStorage $worktree): void
    {
        Bus::fake([DeleteProjectVolume::class]);

        $this->app->call(new RemoveAbandonedWorktree($worktree->project_id, $worktree->id)->handle(...));
    }
}
