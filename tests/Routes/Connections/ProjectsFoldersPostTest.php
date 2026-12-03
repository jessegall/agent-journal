<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Projects\Commands\AskProjectExport\AskProjectExportCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner asks for a folder of the machine under a name; no one else may.
 */
#[TestsRoute('POST', 'connections.projects.folders')]
final class ProjectsFoldersPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->payload(['exportId' => 'books', 'hostPath' => '/home/lee/books'])
            ->expects(AskProjectExportCommand::class, ['exportId' => 'books', 'hostPath' => '/home/lee/books'])
            ->hiddenFrom('Member');
    }
}
