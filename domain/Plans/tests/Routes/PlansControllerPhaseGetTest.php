<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Routes;

use Domain\Plans\Http\Controllers\PlansController;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtures;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens a phase of a plan.
 */
#[TestsRoute('GET', 'plans.phase')]
final class PlansControllerPhaseGetTest extends GuardedRouteEntryTestCase
{
    public function test_an_empty_phase_opens_beside_the_plans_list_with_its_counts_and_its_tasks(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $this->actingAs($this->journal->ownerUser())
            ->get(route($this->entry()->name, $call->parameters))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(PlansController::PAGE)
                ->has('layout.rows', 1)
                ->where('phase.title', 'Design')
                ->where('phase.totalTasks', 0)
                ->has('phase.tasks.rows', 0)
                ->missing('phase.checkReceipt')
                ->where('reader', null)
                ->where('planTask', null)
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(PlansDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $plans = $journal->owner()->fixtures(
            PlanFixtures::class,
        )->plan('Release')->withPlan('Release', fn (TestPlan $plan) => $plan
            ->addPhase('Design'));

        return RouteCall::as(Caller::User)
            ->parameters([
                'plan' => $plans->planCalled('Release')->number,
                'phase' => $plans->phaseCalled('Design')->number,
            ]);
    }
}
