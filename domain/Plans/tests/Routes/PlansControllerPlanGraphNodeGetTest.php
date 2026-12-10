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
 * The owner opens a plan's Graph with one task chosen, by its own address.
 */
#[TestsRoute('GET', 'plans.plan-graph-node')]
final class PlansControllerPlanGraphNodeGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_task_the_address_names_is_selected_in_the_graph(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $plan = $journal->fixtures(PlanFixtureBuilder::class)->createPlan('Release');
        $node = '01JX0000000000000000000000';

        $this->actingAs($journal->ownerUser())
            ->get(route('plans.plan-graph-node', ['plan' => $plan->number, 'node' => $node]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('tab', 'graph')
                ->where('graph.selectedId', $node)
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
            ->parameters(['plan' => $plan->number, 'node' => '01JX0000000000000000000000']);
    }
}
