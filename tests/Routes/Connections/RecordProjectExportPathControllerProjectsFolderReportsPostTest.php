<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Projects\Commands\RecordProjectExportPath\RecordProjectExportPathCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Entries\RouteEntryTestCase;
use Tests\Support\Seeding\TestJournal;

/**
 * A folder's command reports the folder's real path, and its computer's name when that is not the journal's, with its
 * one-time code as a bearer, with no session.
 */
#[TestsRoute('POST', 'connections.projects.folder-reports')]
final class RecordProjectExportPathControllerProjectsFolderReportsPostTest extends RouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        return RouteCall::as(Caller::Public)
            ->headers(['Authorization' => 'Bearer one-time-code'])
            ->payload(['path' => '/home/lee/my shop', 'machine' => 'lees-mac'])
            ->expects(RecordProjectExportPathCommand::class, ['path' => '/home/lee/my shop', 'hostMachineName' => 'lees-mac']);
    }
}
