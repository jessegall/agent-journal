<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Routes;

use Domain\Plans\Http\Controllers\PlansController;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtures;
use Domain\Plans\Tests\Fixtures\TestPhase;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Domain\Tasks\Tests\Fixtures\TaskFixtures;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens a task of a plan.
 */
#[TestsRoute('GET', 'plans.plan-task')]
final class PlansControllerPlanTaskGetTest extends GuardedRouteEntryTestCase
{
    public function test_a_task_of_the_plan_opens_beside_the_plans_with_the_way_back_and_its_own_page(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $this->actingAs($this->journal->ownerUser())
            ->get(route($this->entry()->name, $call->parameters))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(PlansController::PAGE)
                ->where('planTask.title', 'Ship the dock')
                ->where('planTask.planUrl', route('plans.plan', ['plan' => $call->parameters['plan']], false))
                ->where('planTask.taskUrl', route('tasks.task', ['task' => $call->parameters['task']], false))
                ->where('reader', null)
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(PlansDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $task = $journal->owner()->fixtures(TaskFixtures::class)->createTask('Ship the dock');

        $plans = $journal->fixtures(PlanFixtures::class)
            ->plan('Release')
            ->withPlan('Release', fn (TestPlan $plan) => $plan
                ->addPhase('Working')->withPhase('Working', fn (TestPhase $phase) => $phase
                ->place($task->assignmentIdentity())));

        return RouteCall::as(Caller::User)
            ->parameters(['plan' => $plans->planCalled('Release')->number, 'task' => $task->number]);
    }
}
