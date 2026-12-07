<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * A signed-in user reads a profile's shared script draft: nothing is sent on.
 */
#[TestsRoute('POST', 'scripts.draft.show')]
final class ShowProfileDraftControllerDraftShowPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User)->payload([
            'profile' => 'draft-test',
        ]);
    }
}
