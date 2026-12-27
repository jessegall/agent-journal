<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Drivers\CleanUp\Events\AgentCopyMeasured;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Jobs\WorktreeMeasurement;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WorktreeMeasurement::class)]
final class WorktreeMeasurementTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_the_worktree_of_an_agent_is_measured_once_a_day(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        [$agent] = $this->hostWithCopy($project, $docker, FolderMode::Worktree);

        $docker->output = "size 4096\n";

        $this->recordEvents();
        $this->runJob();
        $this->runJob();

        $this->assertRaisedTimes(AgentCopyMeasured::class, 1);
        $this->assertRaised(
            AgentCopyMeasured::class,
            static fn (AgentCopyMeasured $event): bool => [$event->actorId, $event->bytes->get()]
                === [$agent->actorId, 4096],
        );

        $this->travel(25)->hours();
        $this->runJob();

        $this->assertRaisedTimes(AgentCopyMeasured::class, 2);
    }

    public function test_a_separate_copy_is_not_measured(): void
    {
        $this->actor();

        $this->hostWithCopy($this->readyProject(), $this->agentsDocker(), FolderMode::SeparateCopy);

        $this->recordEvents();
        $this->runJob();

        $this->assertNotRaised(AgentCopyMeasured::class);
    }

    private function runJob(): void
    {
        $this->app->call(new WorktreeMeasurement()->handle(...));
    }
}
