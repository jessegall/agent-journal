<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Jobs;

use App\Engine\Drivers\CleanUp\Events\AgentCopyMeasured;
use Domain\Projects\Enums\FolderMode;
use Domain\Projects\Exceptions\ProjectRefused;
use Domain\Projects\Jobs\MeasureAgentCopy;
use Domain\Projects\Models\ProjectCheckout;
use Domain\Projects\Tests\Support\SeedsNativeHosts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(MeasureAgentCopy::class)]
final class MeasureAgentCopyTest extends EngineTestCase
{
    use SeedsNativeHosts;

    public function test_the_size_of_a_copy_is_told_and_one_that_cannot_be_read_stays_due(): void
    {
        $this->actor();

        $project = $this->readyProject();
        $docker = $this->agentsDocker();
        [$agent] = $this->hostWithCopy($project, $docker, FolderMode::Worktree);

        $this->recordEvents();

        $docker->exitCode = 1;

        $this->assertThrows(fn () => $this->measure($agent->actorId), ProjectRefused::class);
        $this->assertTrue($this->isDue($agent->actorId));

        $docker->exitCode = 0;
        $docker->output = "size 4096\n";

        $this->measure($agent->actorId);

        $this->assertFalse($this->isDue($agent->actorId));
        $this->assertRaised(
            AgentCopyMeasured::class,
            static fn (AgentCopyMeasured $event): bool => [$event->actorId, $event->bytes->get()]
                === [$agent->actorId, 4096],
        );
    }

    private function isDue(string $actorId): bool
    {
        return ProjectCheckout::query()->forActor($actorId)->dueForMeasurement()->exists();
    }

    private function measure(string $actorId): void
    {
        $this->app->call(new MeasureAgentCopy($actorId)->handle(...));
    }
}
