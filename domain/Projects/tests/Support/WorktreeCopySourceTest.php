<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Enums\ProjectCheckoutStatus;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Support\WorktreeCopySource;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(WorktreeCopySource::class)]
final class WorktreeCopySourceTest extends EngineTestCase
{
    use SeedsNativeHosts;

    #[WritesRecords('a copy whose making failed before there was a folder')]
    public function test_a_copy_that_was_never_made_holds_its_agent_nowhere_and_ends_with_it(): void
    {
        $this->actor();

        $docker = $this->agentsDocker();
        [$host, $checkout] = $this->hostWithCopy($this->readyProject(), $docker, FolderMode::Worktree);

        ProjectCheckout::query()->whereKey($checkout->id)->update([
            'status' => ProjectCheckoutStatus::Failed,
            'branch' => null,
        ]);

        // What Git would say of the folder, were it asked.
        $docker->output = "unmerged abc123 Work\n";

        $source = $this->app->make(WorktreeCopySource::class);
        $copy = $source->copyOf($host->actorId)->get();

        $this->assertSame([], $copy->blockers([]));

        $copy->remove([]);

        $this->assertSame(ProjectCheckoutStatus::Ended, $checkout->fresh()->status);
        $this->assertTrue($source->copyOf($host->actorId)->isEmpty());
    }
}
