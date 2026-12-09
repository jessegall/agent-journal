<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Routes;

use Domain\Plans\Commands\SuggestPlanGraph\SuggestPlanGraphCommand;
use Domain\Plans\Commands\UndoPlanGraph\UndoPlanGraphCommand;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner undoes the waits they last applied to a plan's tasks.
 */
#[TestsRoute('POST', 'plans.undo-waits')]
final class UndoPlanGraphPageControllerUndoWaitsPostTest extends GuardedRouteEntryTestCase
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
            ->reply(UndoPlanGraphCommand::class, null)
            ->expects(UndoPlanGraphCommand::class, ['planId' => $plan->id]);
    }
}
