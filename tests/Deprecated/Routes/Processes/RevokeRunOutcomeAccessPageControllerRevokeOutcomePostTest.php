<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Processes\Commands\RevokeRunOutcomeAccess\RevokeRunOutcomeAccessCommand;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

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
