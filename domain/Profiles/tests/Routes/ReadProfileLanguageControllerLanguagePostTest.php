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
 * A signed-in user reads the language profile scripts are written in: nothing is sent on.
 */
#[TestsRoute('POST', 'scripts.language')]
final class ReadProfileLanguageControllerLanguagePostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User);
    }
}
