<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Connections;

use App\Deprecated\Projects\Commands\ConnectProjectFolder\ConnectProjectFolderCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner connects an exported folder as a project under a label, or retries it; no one else may.
 */
#[TestsRoute('POST', 'connections.projects.connect')]
final class ConnectProjectFolderControllerProjectsConnectPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->payload(['exportId' => 'orchard', 'label' => 'Orchard'])
            ->expects(ConnectProjectFolderCommand::class, ['exportId' => 'orchard', 'label' => 'Orchard'])
            ->hiddenFrom('Member');
    }
}
