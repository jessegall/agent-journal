<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Routes;

use App\Support\Data\RecordIdentity;
use Domain\Plans\Commands\RequestPlanReview\RequestPlanReviewCommand;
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
 * The owner asks for a review of a plan.
 */
#[TestsRoute('POST', 'plans.request-review')]
final class RequestPlanReviewPageControllerRequestReviewPostTest extends GuardedRouteEntryTestCase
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
            ->reply(RequestPlanReviewCommand::class, new RecordIdentity('plans.plan-review-edition', (string) Str::ulid()))
            ->expects(RequestPlanReviewCommand::class, [
                'planId' => $plan->id,
                'reviewers' => [$journal->actorCalled('Owner')],
            ]);
    }
}
