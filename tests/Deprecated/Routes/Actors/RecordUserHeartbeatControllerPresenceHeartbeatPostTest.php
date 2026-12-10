<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Actors;

use App\Deprecated\Sessions\Commands\RecordUserHeartbeat\RecordUserHeartbeatCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A signed-in user's open page says they are still there.
 */
#[TestsRoute('POST', 'actors.presence.heartbeat')]
final class RecordUserHeartbeatControllerPresenceHeartbeatPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User)->expects(RecordUserHeartbeatCommand::class);
    }
}
