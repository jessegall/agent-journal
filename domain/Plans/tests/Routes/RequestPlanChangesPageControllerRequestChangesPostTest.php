<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Routes;

use App\Support\Data\RecordIdentity;
use Domain\Plans\Commands\RequestPlanChanges\RequestPlanChangesCommand;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner asks for changes to an edition of a plan under review.
 */
#[TestsRoute('POST', 'plans.request-changes')]
final class RequestPlanChangesPageControllerRequestChangesPostTest extends GuardedRouteEntryTestCase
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
            ->headers(['Idempotency-Key' => 'review-1'])
            ->payload(['edition' => 1, 'reason' => 'Split the second phase.'])
            ->reply(RequestPlanChangesCommand::class, new RecordIdentity('plans.plan-review-edition', (string) Str::ulid()))
            ->expects(RequestPlanChangesCommand::class, [
                'planId' => $plan->id,
                'editionNumber' => 1,
                'requestKey' => 'review-1',
                'reason' => 'Split the second phase.',
            ]);
    }
}
