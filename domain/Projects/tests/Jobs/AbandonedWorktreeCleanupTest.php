<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use Domain\Core\Agents\Commands\DeleteAgent\DeleteAgentCommand;
use Domain\Core\Agents\Data\DeleteAgentData;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Jobs\AbandonedWorktreeCleanup;
use Domain\Projects\Jobs\CleanUpAbandonedAgent;
use Domain\Projects\Tests\Support\SeedsManyCheckouts;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\CountsDatabaseQueries;
use Tests\Support\EngineTestCase;

#[TestSubject(AbandonedWorktreeCleanup::class)]
final class AbandonedWorktreeCleanupTest extends EngineTestCase
{
    use CountsDatabaseQueries;
    use SeedsManyCheckouts;
    use SeedsNativeHosts;

    public function test_a_round_queues_a_job_for_each_deleted_agent_with_a_worktree_and_starts_no_container(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        $gone = [];

        foreach (range(1, 3) as $ignored) {
            [$gone[]] = $this->hostWithCopy($project, $docker, FolderMode::Worktree);
        }

        $this->hostWithCopy($project, $docker, FolderMode::Worktree);

        $started = count($docker->startedContainers);

        Bus::fake([CleanUpAbandonedAgent::class]);

        foreach ($gone as $agent) {
            $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new()));
        }

        $this->runJob();

        $this->assertCount($started, $docker->startedContainers);
        $this->assertEqualsCanonicalizing(array_column($gone, 'actorId'), $this->cleanedUpActorIds());
    }

    public function test_a_separate_copy_of_a_deleted_agent_stays(): void
    {
        $this->actor();

        $project = $this->readyProject();
        [$agent] = $this->hostWithCopy($project, $this->agentsDocker(), FolderMode::SeparateCopy);

        Bus::fake([CleanUpAbandonedAgent::class]);

        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new()));
        $this->runJob();

        $this->assertSame([], $this->cleanedUpActorIds());
    }

    #[WritesRecords('more copies than a test has time to make')]
    public function test_a_round_takes_a_bounded_page_and_later_rounds_reach_every_copy(): void
    {
        $this->actor();

        $project = $this->readyProject();
        [$agent, $checkout] = $this->hostWithCopy($project, $this->agentsDocker(), FolderMode::Worktree);
        $abandoned = $this->copiesOf($checkout, 250);

        Bus::fake([CleanUpAbandonedAgent::class]);

        $queries = $this->queriesOn('project_checkouts', $this->runRound(...));

        $this->assertCount(1, $queries);
        $this->assertStringContainsString('limit 100', $queries[0]);
        $this->assertLessThanOrEqual(100, count($this->cleanedUpActorIds()));

        $this->runRound();
        $this->runRound();

        $this->assertEqualsCanonicalizing($abandoned, $this->cleanedUpActorIds());
    }

    public function test_a_deleted_agent_is_cleaned_up_without_waiting_for_a_round(): void
    {
        $this->actor();

        [$agent] = $this->hostWithCopy($this->readyProject(), $this->agentsDocker(), FolderMode::Worktree);

        Bus::fake([CleanUpAbandonedAgent::class]);

        $this->dispatch(new DeleteAgentCommand($agent->id, DeleteAgentData::new()));

        $this->assertSame([$agent->actorId], $this->cleanedUpActorIds());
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

        $this->runRound();
    }

    private function runRound(): void
    {
        $this->app->call([new AbandonedWorktreeCleanup(), 'handle']);
    }
}
