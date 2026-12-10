<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Connections;

use App\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner asks for a command to add a folder, naming the folder the browser chose; no one else may.
 */
#[TestsRoute('POST', 'connections.projects.folder-attempts')]
final class IssueProjectExportAttemptControllerProjectsFolderAttemptsPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->payload(['folderName' => 'shop'])
            ->expects(IssueProjectExportAttemptCommand::class, ['folderName' => 'shop'])
            ->reply(IssueProjectExportAttemptCommand::class, '01jd8x0g9m3qz6v4k2t7r5w1ca')
            ->hiddenFrom('Member');
    }
}
