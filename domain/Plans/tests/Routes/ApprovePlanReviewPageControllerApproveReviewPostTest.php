<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Routes;

use App\Support\Data\RecordIdentity;
use Domain\Plans\Commands\ApprovePlanReview\ApprovePlanReviewCommand;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Illuminate\Support\Str;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner approves an edition of a plan under review.
 */
#[TestsRoute('POST', 'plans.approve-review')]
final class ApprovePlanReviewPageControllerApproveReviewPostTest extends GuardedRouteEntryTestCase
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
            ->payload(['edition' => 1])
            ->reply(ApprovePlanReviewCommand::class, new RecordIdentity('plans.plan-review-edition', (string) Str::ulid()))
            ->expects(ApprovePlanReviewCommand::class, [
                'planId' => $plan->id,
                'editionNumber' => 1,
                'requestKey' => 'review-1',
            ]);
    }
}
