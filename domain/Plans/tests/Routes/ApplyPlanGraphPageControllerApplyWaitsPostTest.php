<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Routes;

use Domain\Plans\Commands\ApplyPlanGraph\ApplyPlanGraphCommand;
use Domain\Plans\Commands\SuggestPlanGraph\SuggestPlanGraphCommand;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner applies the suggested waits between a plan's tasks.
 */
#[TestsRoute('POST', 'plans.apply-waits')]
final class ApplyPlanGraphPageControllerApplyWaitsPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(PlansDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $plan = $journal->owner()->fixtures(PlanFixtureBuilder::class)->createPlan('Release');
        $journal->asOwner(new SuggestPlanGraphCommand($plan->id));

        return RouteCall::as(Caller::User)
            ->parameters(['plan' => $plan->number])
            ->reply(ApplyPlanGraphCommand::class, null)
            ->expects(ApplyPlanGraphCommand::class, ['planId' => $plan->id]);
    }
}
