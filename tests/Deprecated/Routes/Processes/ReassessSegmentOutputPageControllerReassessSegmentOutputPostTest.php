<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Processes\Commands\ReassessSegmentOutput\ReassessSegmentOutputCommand;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'processes.reassess-segment-output')]
final class ReassessSegmentOutputPageControllerReassessSegmentOutputPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $run = (string) Str::ulid();
        $segment = (string) Str::ulid();
        $receipt = (string) Str::ulid();

        return RouteCall::as(Caller::User)
            ->parameters(['run' => $run, 'segment' => $segment])
            ->reply(ReassessSegmentOutputCommand::class, $receipt)
            ->expects(ReassessSegmentOutputCommand::class, ['processRunId' => $run, 'segmentRunId' => $segment]);
    }
}
