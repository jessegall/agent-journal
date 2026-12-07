<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Routes;

use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens a plan's Graph tab by its own address.
 */
#[TestsRoute('GET', 'plans.plan-graph')]
final class PlansControllerPlanGraphGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_graph_tab_reads_the_graph_and_not_the_outline(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $plan = $journal->fixtures(PlanFixtureBuilder::class)->createPlan('Release');

        $this->actingAs($journal->ownerUser())
            ->get(route('plans.plan-graph', ['plan' => $plan->number]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('tab', 'graph')
                ->where('graph.returnAddress', route('plans.plan-graph', ['plan' => $plan->number], false))
                ->has('graph.nodes')
                ->missing('outline')
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...DomainBoot::withRequirements(PlansDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $plan = $journal->owner()->installProfiles()->fixtures(PlanFixtureBuilder::class)->createPlan('Release');

        return RouteCall::as(Caller::User)
            ->parameters(['plan' => $plan->number]);
    }
}
