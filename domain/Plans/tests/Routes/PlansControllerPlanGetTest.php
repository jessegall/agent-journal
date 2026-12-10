<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Routes;

use Domain\Plans\Http\Layouts\Plans\PlansPageLayout;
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
 * The owner opens a plan's page.
 */
#[TestsRoute('GET', 'plans.plan')]
final class PlansControllerPlanGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_plan_opens_in_the_reader_beside_the_list_at_its_tasks(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $plan = $journal->fixtures(PlanFixtureBuilder::class)->createPlan('Release');

        $this->actingAs($journal->ownerUser())
            ->get(route('plans.plan', ['plan' => $plan->number]))
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(PlansPageLayout::COMPONENT)
                ->has('results.items', 1)
                ->where('target.card.number', (string) $plan->number)
                ->where('tab', 'tasks')
                ->where('target.tabs.1.href', route('plans.plan-graph', ['plan' => $plan->number], false))
                ->has('phaseHeadings.phases')
                ->missing('graph')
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
