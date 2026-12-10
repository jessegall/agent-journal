<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Routes;

use Domain\Plans\Http\Layouts\Plans\PlansPageLayout;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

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
                ->component(PlansPageLayout::COMPONENT)
                ->has('results.items', 1)
                ->where('target.title', 'Design')
                ->where('target.totalTasks', 0)
                ->has('phaseTasks_'.$call->parameters['phase'].'.records', 0)
                ->missing('target.checkReceipt')
                ->missing('tab')
                ->etc());
    }

    public function test_a_stale_phase_revision_replaces_the_requested_task_page(): void
    {
        $call = $this->arrangedCall();
        $this->journal->installProfiles();
        $number = $call->parameters['phase'];
        $path = 'phaseTasks_'.$number;
        $address = route($this->entry()->name, [
            ...$call->parameters,
            'phase_'.$number.'_after' => 50,
            'revision' => 999,
        ]);

        $this->actingAs($this->journal->ownerUser())->get($address)->assertInertia(
            fn (AssertableInertia $page) => $page->reloadOnly(
                $path,
                fn (AssertableInertia $later) => $later->where($path.'.isRevisionChanged', true)
                    ->where($path.'.after', '0')
                    ->missing('target')
                    ->etc(),
            )->etc(),
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(PlansDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $plans = $journal->owner()->fixtures(
            PlanFixtureBuilder::class,
        )->plan('Release')->withPlan('Release', fn (TestPlan $plan) => $plan
            ->addPhase('Design'));

        return RouteCall::as(Caller::User)
            ->parameters([
                'plan' => $plans->planCalled('Release')->number,
                'phase' => $plans->phaseCalled('Design')->number,
            ]);
    }
}
