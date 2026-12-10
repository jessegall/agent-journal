<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Processes\Commands\VerifyRestoredOutput\VerifyRestoredOutputCommand;
use App\Deprecated\Processes\Data\RestoredCaptureState;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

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
