<?php

declare(strict_types=1);

namespace Tests\Routes\Processes;

use App\Processes\Commands\ReassessSegmentOutput\ReassessSegmentOutputCommand;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'processes.reassess-segment-output')]
final class ReassessSegmentOutputPageControllerReassessSegmentOutputPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $segment = (string) Str::ulid();
        $receipt = (string) Str::ulid();

        return RouteCall::as(Caller::User)
            ->parameters(['segment' => $segment])
            ->reply(ReassessSegmentOutputCommand::class, $receipt)
            ->expects(ReassessSegmentOutputCommand::class, ['segmentRunId' => $segment]);
    }
}
