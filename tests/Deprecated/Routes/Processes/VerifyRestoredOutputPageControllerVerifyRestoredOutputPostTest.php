<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Processes\Commands\VerifyRestoredOutput\VerifyRestoredOutputCommand;
use App\Processes\Data\RestoredCaptureState;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner checks a run's output against its original checksums after it was restored to the disk.
 */
#[TestsRoute('POST', 'processes.verify-restored-output')]
final class VerifyRestoredOutputPageControllerVerifyRestoredOutputPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $runId = strtolower((string) Str::ulid());

        return RouteCall::as(Caller::User)
            ->parameters([
                'run' => $runId,
            ])
            ->reply(VerifyRestoredOutputCommand::class, new RestoredCaptureState([]))
            ->expects(VerifyRestoredOutputCommand::class, [
                'runId' => $runId,
            ]);
    }
}
