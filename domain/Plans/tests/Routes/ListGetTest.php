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
 * The owner opens the list of plans.
 */
#[TestsRoute('GET', 'plans.list')]
final class ListGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_page_sends_its_filters_the_plans_they_find_and_the_plan_types(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $journal->fixtures(PlanFixtures::class)->createPlan('An example');

        $this->actingAs($journal->ownerUser())->get(route('plans.list', ['q' => 'example']))->assertInertia(
            fn (AssertableInertia $page) => $page->component(PlansController::PAGE)
                ->where('filters.q', 'example')
                ->where('plans.total', 1)
                ->where('plans.rows.0.card.title', 'An example')
                ->has('types')
                ->etc(),
        );
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(PlansDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}
