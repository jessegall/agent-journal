<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Routes;

use Domain\Plans\Http\Controllers\PlansController;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtures;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens a plan's page.
 */
#[TestsRoute('GET', 'plans.plan')]
final class PlansControllerPlanGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_plan_opens_in_the_reader_beside_the_list_at_its_tasks(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $plan = $journal->fixtures(PlanFixtures::class)->createPlan('Release');

        $this->actingAs($journal->ownerUser())
            ->get(route('plans.plan', ['plan' => $plan->number]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(PlansController::PAGE)
                ->has('layout.rows', 1)
                ->where('reader.card.number', (string) $plan->number)
                ->where('reader.tab', 'tasks')
                ->has('reader.outline.outline')
                ->where('reader.graph', null)
                ->etc());
    }

    public function test_the_graph_tab_reads_the_graph_and_not_the_outline(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $plan = $journal->fixtures(PlanFixtures::class)->createPlan('Release');

        $this->actingAs($journal->ownerUser())
            ->get(route('plans.plan', ['plan' => $plan->number, 'tab' => 'graph']))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->where('reader.tab', 'graph')
                ->has('reader.graph.nodes')
                ->where('reader.outline', null)
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(PlansDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $plan = $journal->owner()->installProfiles()->fixtures(PlanFixtures::class)->createPlan('Release');

        return RouteCall::as(Caller::User)
            ->parameters(['plan' => $plan->number]);
    }
}
