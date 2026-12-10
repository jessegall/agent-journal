<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Processes\Commands\RevokeRunOutcomeAccess\RevokeRunOutcomeAccessCommand;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'processes.revoke-outcome')]
final class RevokeRunOutcomeAccessPageControllerRevokeOutcomePostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $run = (string) Str::ulid();

        return RouteCall::as(Caller::User)
            ->parameters(['run' => $run])
            ->expects(RevokeRunOutcomeAccessCommand::class, ['runId' => $run]);
    }
}
