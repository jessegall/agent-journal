<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Jobs\CleanUpAbandonedAgent;
use Domain\Projects\Jobs\CleanUpIfAbandoned;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CleanUpIfAbandoned::class)]
final class CleanUpIfAbandonedTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_an_agent_in_the_lists_keeps_its_worktree_and_a_deleted_one_is_cleaned_up(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        [$shown] = $this->hostWithCopy($project, $docker, FolderMode::Worktree);
        [$gone] = $this->hostWithCopy($project, $docker, FolderMode::Worktree);

        Bus::fake([CleanUpAbandonedAgent::class]);

        $this->dispatch(new DeleteAgentCommand($gone->id, DeleteAgentData::new()));

        Bus::fake([CleanUpAbandonedAgent::class]);

        $this->app->call(new CleanUpIfAbandoned([$shown->actorId, $gone->actorId])->handle(...));

        Bus::assertDispatchedTimes(CleanUpAbandonedAgent::class, 1);
        Bus::assertDispatched(
            CleanUpAbandonedAgent::class,
            static fn (CleanUpAbandonedAgent $job): bool => $job->actorId === $gone->actorId,
        );
    }
}
