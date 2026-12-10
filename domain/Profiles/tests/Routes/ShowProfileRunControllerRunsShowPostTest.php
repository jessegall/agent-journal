<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use App\Actors\ActorReference;
use App\Sessions\Support\StartProfileKey;
use App\States\Dtos\WorkReference;
use Domain\Profiles\Models\ProfileRun;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * A signed-in user reads one of their own profile runs with its step results: nothing is sent on.
 */
#[TestsRoute('POST', 'scripts.runs.show')]
final class ShowProfileRunControllerRunsShowPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $actor = ActorReference::of($journal->owner()->ownerUser());
        $run = ProfileRun::create(
            $actor,
            WorkReference::free('ask'),
            StartProfileKey::fromString('journal-worker'),
            1,
            str_repeat('a', 64),
            'trigger-1',
            1,
        );

        return RouteCall::as(Caller::User)->payload([
            'id' => $run->id,
        ]);
    }
}
