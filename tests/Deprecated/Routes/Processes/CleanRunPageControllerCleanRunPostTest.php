<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Processes;

use App\Deprecated\Processes\Commands\CleanProcessOutput\CleanProcessOutputCommand;
use App\Deprecated\Processes\Data\CleanPreview;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Processes\RunsAcmeRequests;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner cleans the output of one run.
 */
#[TestsRoute('POST', 'processes.clean-run')]
final class CleanRunPageControllerCleanRunPostTest extends GuardedRouteEntryTestCase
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
            ->reply(CleanProcessOutputCommand::class, new CleanPreview([
                $runId,
            ], [], 0, true))
            ->expects(CleanProcessOutputCommand::class, [
                'runIds' => [
                    $runId,
                ],
                'isPreview' => false,
            ]);
    }
}
