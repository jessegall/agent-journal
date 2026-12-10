<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Actors\ActorReference;
use Domain\Plans\Commands\ApplyPlanGraph\ApplyPlanGraphCommand;
use Domain\Plans\Commands\SuggestPlanGraph\SuggestPlanGraphCommand;
use Domain\Plans\Commands\UndoPlanGraph\UndoPlanGraphCommand;
use Domain\Plans\Exceptions\PlanGraphChangeMissing;
use Domain\Plans\Models\Plan;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPhase;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Domain\Plans\Tests\TestCase;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskDependency;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Illuminate\Support\Str;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * The planner undoes their apply: the earlier waits come back, and with nothing left to undo, Undo is refused.
 */
#[TestsCommand(UndoPlanGraphCommand::class)]
final class UndoPlanGraphTest extends TestCase
{
    use RefreshHookDatabase;

    private Plan $plan;

    private Task $design;

    private Task $build;

    protected function setUp(): void
    {
        parent::setUp();

        $this->journal->installProfiles()->owner();
        $tasks = $this->journal->fixtures(TaskFixtureBuilder::class)->task('Design')->task('Build');
        $this->design = $tasks->taskCalled('Design');
        $this->build = $tasks->taskCalled('Build');
        $this->plan = $this->journal->fixtures(PlanFixtureBuilder::class)
            ->plan('Ship')
            ->withPlan('Ship', fn (TestPlan $plan) => $plan
                ->addPhase('Design')->withPhase('Design', fn (TestPhase $phase) => $phase
                ->withTasks($this->design->assignmentIdentity()))->addPhase('Build'))
            ->withPhase('Build', fn (TestPhase $phase) => $phase->withTasks($this->build->assignmentIdentity()))
            ->planCalled('Ship');
        $this->build->createTaskDependency($this->design, ActorReference::system());
        $this->journal->asOwner(new SuggestPlanGraphCommand($this->plan->id));
    }

    public function test_undo_restores_the_original_waits_once(): void
    {
        $this->asOwnerKeyed(new ApplyPlanGraphCommand($this->plan->id));

        $this->asOwnerKeyed(new UndoPlanGraphCommand($this->plan->id));

        $this->assertSame(1, TaskDependency::query()->where('dependent_task_id', $this->build->id)->count());
        $this->assertThrows(
            fn () => $this->asOwnerKeyed(new UndoPlanGraphCommand($this->plan->id)),
            PlanGraphChangeMissing::class,
        );
    }

    private function asOwnerKeyed(object $command): mixed
    {
        return $this->journal->asOwnerReading(fn () => $this->journal->run($command, strtolower((string) Str::ulid())));
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
