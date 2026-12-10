<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Agents;

use App\Sessions\Commands\ReleaseStopHold\ReleaseStopHoldCommand;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'agents.release-stop-hold')]
final class ReleaseStopHoldControllerReleaseStopHoldPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $agent = $journal->owner()->createAgent('Main');
        $hold = (string) Str::ulid();

        return RouteCall::as(Caller::User)
            ->parameters(['agent' => $agent->id, 'hold' => $hold])
            ->expects(ReleaseStopHoldCommand::class, ['agentId' => $agent->id, 'holdId' => $hold]);
    }
}
