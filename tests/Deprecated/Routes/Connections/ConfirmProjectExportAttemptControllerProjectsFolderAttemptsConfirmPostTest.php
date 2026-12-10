<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Connections;

use App\Deprecated\Projects\Commands\ConfirmProjectExportAttempt\ConfirmProjectExportAttemptCommand;
use App\Deprecated\Projects\Data\ConfirmedProjectExport;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner confirms the folder a command reported; no one else may.
 */
#[TestsRoute('POST', 'connections.projects.folder-attempts.confirm')]
final class ConfirmProjectExportAttemptControllerProjectsFolderAttemptsConfirmPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['attempt' => '01jd8x0g9m3qz6v4k2t7r5w1ca'])
            ->expects(ConfirmProjectExportAttemptCommand::class, ['attemptId' => '01jd8x0g9m3qz6v4k2t7r5w1ca'])
            ->reply(ConfirmProjectExportAttemptCommand::class, ConfirmedProjectExport::requested('01jd8x0g9m3qz6v4k2t7r5w1cb'))
            ->hiddenFrom('Member');
    }
}
