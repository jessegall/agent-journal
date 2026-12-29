<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Docker\Contracts\DockerService;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Jobs\CleanUpAbandonedAgent;
use Domain\Projects\Jobs\MeasureAgentCopy;
use Domain\Projects\Jobs\RemoveAbandonedWorktree;
use Domain\Projects\Tests\Support\PreparesCheckouts;
use Domain\Projects\Tests\Support\SeedsLinks;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RunsWhileDockerIsAway;

#[TestSubject(CleanUpAbandonedAgent::class)]
final class CleanUpAbandonedAgentTest extends EngineTestCase
{
    use PreparesCheckouts;
    use RunsWhileDockerIsAway;
    use SeedsLinks;
    use SeedsNativeHosts;

    public function test_the_worktree_goes_once_its_work_is_merged_and_each_look_is_one_container(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        [$agent, $checkout] = $this->hostWithCopy($project, $docker, FolderMode::Worktree);

        Bus::fake([RemoveAbandonedWorktree::class]);

        $started = count($docker->startedContainers);
        $docker->output = "unmerged abc123 Work\n";

        $this->cleanUp($agent->actorId);

        Bus::assertNotDispatched(RemoveAbandonedWorktree::class);

        $docker->output = '';

        $this->cleanUp($agent->actorId);

        $this->assertSame(['unmerged', 'unmerged'], self::modesOf(array_slice($docker->startedContainers, $started)));
        Bus::assertDispatched(
            RemoveAbandonedWorktree::class,
            static fn (RemoveAbandonedWorktree $job): bool => $job->storageId === $checkout->storage_id,
        );
    }

    public function test_the_job_waits_while_nothing_answers_at_docker_and_then_cleans_up(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        [$agent] = $this->hostWithCopy($project, $docker, FolderMode::Worktree);

        Bus::fake([RemoveAbandonedWorktree::class]);

        $waiting = $this->leftInLineBy(new CleanUpAbandonedAgent($agent->actorId));

        Bus::assertNotDispatched(RemoveAbandonedWorktree::class);

        $docker->output = '';

        $this->app->instance(DockerService::class, $docker);
        $this->app->make(Dispatcher::class)->dispatchNow($waiting);

        Bus::assertDispatched(RemoveAbandonedWorktree::class);
    }

    public function test_the_jobs_that_look_into_copies_run_on_the_worker_for_long_work(): void
    {
        $this->actor();

        [, $checkout] = $this->hostWithCopy($this->readyProject(), $this->agentsDocker(), FolderMode::Worktree);

        $connections = [
            new CleanUpAbandonedAgent('agent')->connection,
            new MeasureAgentCopy('agent')->connection,
            RemoveAbandonedWorktree::byForce($checkout->asResource())->connection,
        ];

        $this->assertSame(['long', 'long', 'long'], $connections);
    }

    private function cleanUp(string $actorId): void
    {
        $this->app->call(new CleanUpAbandonedAgent($actorId)->handle(...));
    }
}
