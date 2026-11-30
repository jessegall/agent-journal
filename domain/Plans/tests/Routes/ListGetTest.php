<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Routes;

use App\Web\Creation\WindowFactory;
use Domain\Plans\Http\Controllers\PlansController;
use Domain\Plans\Http\Windows\PlansWindow;
use Domain\Plans\Http\Windows\PlansWindowBuilder;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtures;
use Illuminate\Http\Request;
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

    public function test_the_pane_exposes_only_the_compact_rows_and_full_link(): void
    {
        $this->journal->owner();
        $title = 'An example';
        $this->journal->fixtures(PlanFixtures::class)->createPlan($title);
        $factory = new WindowFactory($this->app);
        $factory->register(PlansWindow::class, PlansWindowBuilder::class);

        $pane = $factory->create(PlansWindow::class, Request::create('/?q=example'))->props;

        $this->assertCount(1, $pane->items);
        $this->assertSame($title, $pane->items[0]->label);
        $this->assertSame('Planned', $pane->items[0]->value);
        $this->assertSame('/plans?q=example', $pane->fullUrl);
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
