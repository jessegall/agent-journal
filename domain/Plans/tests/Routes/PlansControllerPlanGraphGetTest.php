<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Routes;

use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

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
                ->has('graph.nodes')
                ->missing('outline')
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(PlansDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $plan = $journal->owner()->installProfiles()->fixtures(PlanFixtureBuilder::class)->createPlan('Release');

        return RouteCall::as(Caller::User)
            ->parameters(['plan' => $plan->number]);
    }
}
