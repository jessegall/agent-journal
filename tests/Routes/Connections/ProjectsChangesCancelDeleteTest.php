<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Projects\Commands\CancelProjectChange\CancelProjectChangeCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner cancels an agent's waiting change; no one else may.
 */
#[TestsRoute('DELETE', 'connections.projects.changes.cancel')]
final class ProjectsChangesCancelDeleteTest extends GuardedRouteEntryTestCase
{
    private const string PROJECT = '01m7y41pesrb3jvbxmhd5ssfer';

    private const string AGENT = '01m7y41pesrb3jvbxmhd5ssfes';

    private const string CHANGE = '01m7y41pesrb3jvbxmhd5ssfet';

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['agent' => self::AGENT, 'change' => self::CHANGE])
            ->payload([])
            ->expects(CancelProjectChangeCommand::class, ['agentId' => self::AGENT, 'changeId' => self::CHANGE])
            ->hiddenFrom('Member');
    }
}
