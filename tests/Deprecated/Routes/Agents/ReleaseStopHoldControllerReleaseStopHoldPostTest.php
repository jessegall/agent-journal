<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Agents;

use App\Sessions\Commands\ReleaseStopHold\ReleaseStopHoldCommand;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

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
