<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Routes;

use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtures;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Illuminate\Support\Collection;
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
final class PhaseGetTest extends GuardedRouteEntryTestCase
{
    public function test_an_empty_phase_opens_beside_the_plans_list_with_its_counts_its_tasks_and_the_way_back(): void
    {
        $readerKeys = [
            'title',
            'metadata',
            'facts',
            'progress',
            'receipt',
            'tasks',
            'back',
        ];

        $call = $this->arrangedCall();
        $this->journal->installProfiles();

        $visit = $this->actingAs($this->journal->ownerUser())->get(route($this->entry()->name, $call->parameters));

        $visit->assertOk()->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component('layout/DeclaredLayout')
                ->where('page.status', 'ready')
                ->where('page.data.root.children.1.children.1.key', 'detail')
                ->where(
                    'page.data.root.children.1.children.1.children',
                    fn (Collection $children) => $children->pluck('key')->intersect($readerKeys)->values()->all()
                        === $readerKeys,
                )
                ->missing('page.data.shown'),
        );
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
