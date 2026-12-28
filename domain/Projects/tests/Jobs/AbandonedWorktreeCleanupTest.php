<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Jobs\AbandonedWorktreeCleanup;
use Domain\Projects\Jobs\CleanUpAbandonedAgent;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AbandonedWorktreeCleanup::class)]
final class AbandonedWorktreeCleanupTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_a_round_queues_a_job_for_each_deleted_agent_with_a_worktree_and_starts_no_container(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $actorIds = [];

        foreach (range(1, 3) as $ignored) {
            [$agent] = $this->hostWithCopy($project, $docker, FolderMode::Worktree);

            $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new()));

            $actorIds[] = $agent->actorId;
        }

        $this->hostWithCopy($project, $docker, FolderMode::Worktree);

        $started = count($docker->startedContainers);

        $this->runJob();

        $this->assertCount($started, $docker->startedContainers);
        $this->assertEqualsCanonicalizing($actorIds, $this->cleanedUpActorIds());
    }

    public function test_a_separate_copy_of_a_deleted_agent_stays(): void
    {
        $this->actor();

        $project = $this->readyProject();
        [$agent] = $this->hostWithCopy($project, $this->agentsDocker(), FolderMode::SeparateCopy);

        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new()));
        $this->runJob();

        $this->assertSame([], $this->cleanedUpActorIds());
    }

    /**
     * The agents the round queued a clean-up for.
     *
     * @return list<string>
     */
    private function cleanedUpActorIds(): array
    {
        return Bus::dispatched(CleanUpAbandonedAgent::class)
            ->map(static fn (CleanUpAbandonedAgent $job): string => $job->actorId)
            ->values()
            ->all();
    }

    private function runJob(): void
    {
        Bus::fake([CleanUpAbandonedAgent::class]);

        $this->app->call(new AbandonedWorktreeCleanup()->handle(...));
    }
}
