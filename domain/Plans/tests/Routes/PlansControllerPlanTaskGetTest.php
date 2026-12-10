<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Routes;

use Domain\Plans\Http\Layouts\Plans\PlansPageLayout;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPhase;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens a task of a plan.
 */
#[TestsRoute('GET', 'plans.plan-task')]
final class PlansControllerPlanTaskGetTest extends GuardedRouteEntryTestCase
{
    public function test_a_task_of_the_plan_opens_beside_the_plans_with_the_way_back_and_its_page(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $this->actingAs($this->journal->ownerUser())
            ->get(route($this->entry()->name, $call->parameters))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(PlansPageLayout::COMPONENT)
                ->where('target.title', 'Ship the dock')
                ->where('target.planUrl', route('plans.plan', ['plan' => $call->parameters['plan']], false))
                ->where('target.taskUrl', route('tasks.task', ['task' => $call->parameters['task']], false))
                ->missing('tab')
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(PlansDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $task = $journal->owner()->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');

        $plans = $journal->fixtures(PlanFixtureBuilder::class)
            ->plan('Release')
            ->withPlan('Release', fn (TestPlan $plan) => $plan
                ->addPhase('Working')->withPhase('Working', fn (TestPhase $phase) => $phase
                ->withTasks($task->assignmentIdentity())));

        return RouteCall::as(Caller::User)
            ->parameters(['plan' => $plans->planCalled('Release')->number, 'task' => $task->number]);
    }
}
