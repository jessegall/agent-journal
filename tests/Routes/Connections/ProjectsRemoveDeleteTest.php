<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Projects\Commands\RemoveProject\RemoveProjectCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner removes an exported project; no one else may.
 */
#[TestsRoute('DELETE', 'connections.projects.remove')]
final class ProjectsRemoveDeleteTest extends GuardedRouteEntryTestCase
{
    private const string PROJECT = '01m7y41pesrb3jvbxmhd5ssfer';

    private const string AGENT = '01m7y41pesrb3jvbxmhd5ssfes';

    private const string CHANGE = '01m7y41pesrb3jvbxmhd5ssfet';

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['project' => self::PROJECT])
            ->payload([])
            ->expects(RemoveProjectCommand::class, ['projectId' => self::PROJECT])
            ->hiddenFrom('Member');
    }
}
