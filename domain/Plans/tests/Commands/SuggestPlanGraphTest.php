<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Commands;

use App\Actors\ActorReference;
use Domain\Plans\Commands\SuggestPlanGraph\SuggestPlanGraphCommand;
use Domain\Plans\Models\Plan;
use Domain\Plans\Models\PlanGraphChange;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPhase;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Domain\Plans\Tests\TestCase;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;

/**
 * The planner asks for the waits a plan's tasks need: a wait the phases already imply is left out of the suggestion,
 * and asking again keeps one suggestion for the planner.
 */
#[TestsCommand(SuggestPlanGraphCommand::class)]
final class SuggestPlanGraphTest extends TestCase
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
    }

    public function test_a_wait_the_phases_imply_is_left_out(): void
    {
        $this->journal->asOwner(new SuggestPlanGraphCommand($this->plan->id));

        $change = PlanGraphChange::query()->sole();

        $this->assertSame([], $change->suggestion?->edges);
        $this->assertNull($change->undo);
    }

    public function test_asking_again_keeps_one_suggestion(): void
    {
        $this->journal->asOwner(new SuggestPlanGraphCommand($this->plan->id));
        $this->journal->asOwner(new SuggestPlanGraphCommand($this->plan->id));

        $this->assertSame(1, PlanGraphChange::query()->count());
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
