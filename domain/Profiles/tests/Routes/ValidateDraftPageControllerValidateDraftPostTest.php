<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner checks a script in the profile's editor: the answer holds the checked draft and nothing is sent on.
 */
#[TestsRoute('POST', 'scripts.validate-draft')]
final class ValidateDraftPageControllerValidateDraftPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters([
                'profile' => 'draft-test',
            ])
            ->payload([
                'profile' => 'draft-test',
                'source' => 'start',
            ])
            ->hiddenFrom('Member');
    }
}
