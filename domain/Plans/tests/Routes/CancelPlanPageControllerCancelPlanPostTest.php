<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Routes;

use Domain\Plans\Commands\CancelPlan\CancelPlanCommand;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner cancels a plan at the revision and state they saw.
 */
#[TestsRoute('POST', 'plans.cancel-plan')]
final class CancelPlanPageControllerCancelPlanPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(PlansDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $plan = $journal->owner()->fixtures(PlanFixtureBuilder::class)->createPlan('Release');

        return RouteCall::as(Caller::User)
            ->parameters(['plan' => $plan->number])
            ->payload(['revision' => 1, 'state' => 'planned', 'text' => 'Shipped.'])
            ->expects(CancelPlanCommand::class, [
                'planId' => $plan->id,
                'expectedRevision' => 1,
                'reason' => 'Shipped.',
                'expectedState' => PlanStatus::Planned,
            ]);
    }
}
