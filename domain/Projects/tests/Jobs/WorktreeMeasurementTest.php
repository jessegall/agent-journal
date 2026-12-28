<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Jobs\MeasureAgentCopy;
use Domain\Projects\Jobs\WorktreeMeasurement;
use Domain\Projects\Support\MeasuredCopies;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Illuminate\Support\Facades\Bus;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WorktreeMeasurement::class)]
final class WorktreeMeasurementTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_an_agent_is_measured_again_after_a_day_and_an_hour_after_a_measurement_that_failed(): void
    {
        $this->actor();

        [$agent] = $this->hostWithCopy($this->readyProject(), $this->agentsDocker(), FolderMode::Worktree);

        Bus::fake([MeasureAgentCopy::class]);

        $this->runJob();
        $this->runJob();

        Bus::assertDispatchedTimes(MeasureAgentCopy::class, 1);

        $this->travel(61)->minutes();
        $this->runJob();

        Bus::assertDispatchedTimes(MeasureAgentCopy::class, 2);

        $this->app->make(MeasuredCopies::class)->record($agent->actorId, 4096);

        $this->travel(23)->hours();
        $this->runJob();

        Bus::assertDispatchedTimes(MeasureAgentCopy::class, 2);

        $this->travel(2)->hours();
        $this->runJob();

        Bus::assertDispatchedTimes(MeasureAgentCopy::class, 3);
    }

    public function test_a_separate_copy_is_not_measured(): void
    {
        $this->actor();

        $this->hostWithCopy($this->readyProject(), $this->agentsDocker(), FolderMode::SeparateCopy);

        Bus::fake([MeasureAgentCopy::class]);

        $this->runJob();

        Bus::assertNotDispatched(MeasureAgentCopy::class);
    }

    private function runJob(): void
    {
        $this->app->call(new WorktreeMeasurement()->handle(...));
    }
}
