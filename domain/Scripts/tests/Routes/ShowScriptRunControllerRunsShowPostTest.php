<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Routes;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Sessions\Support\StartProfileKey;
use App\Deprecated\States\Dtos\WorkReference;
use Domain\Scripts\Models\ScriptRun;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;

/**
 * A signed-in user reads one of their own script runs with its recorded steps: nothing is sent on.
 */
#[TestsRoute('POST', 'scripts.runs.show')]
final class ShowScriptRunControllerRunsShowPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $actor = ActorReference::of($journal->owner()->ownerUser());
        $run = ScriptRun::create(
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
