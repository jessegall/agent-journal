<?php

declare(strict_types=1);

namespace Tests\Routes\Processes;

use App\Processes\Commands\ReplayResult\ReplayResultCommand;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'processes.replay-result')]
final class ReplayResultPageControllerReplayResultPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $segment = (string) Str::ulid();
        $receipt = (string) Str::ulid();

        return RouteCall::as(Caller::User)
            ->parameters(['segment' => $segment])
            ->reply(ReplayResultCommand::class, $receipt)
            ->expects(ReplayResultCommand::class, ['segmentRunId' => $segment]);
    }
}
