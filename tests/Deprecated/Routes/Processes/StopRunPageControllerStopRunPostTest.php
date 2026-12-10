<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Processes\Commands\StopProcessRun\StopProcessRunCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner stops a run from its page.
 */
#[TestsRoute('POST', 'processes.stop-run')]
final class StopRunPageControllerStopRunPostTest extends GuardedRouteEntryTestCase
{
    use RunsAcmeRequests;

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();
        $this->openAcmeRequest();
        $runId = $this->normalRun(0, self::PASSED_OUTPUT)->process_run_id;

        $journal->actAs('Owner');

        return RouteCall::as(Caller::User)
            ->parameters([
                'run' => $runId,
            ])
            ->reply(StopProcessRunCommand::class, $runId)
            ->expects(StopProcessRunCommand::class, [
                'runId' => $runId,
                'reason' => 'stopped from the run page',
            ]);
    }
}
