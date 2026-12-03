<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Projects\Commands\ReattachProjectFolder\ReattachProjectFolderCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner brings a removed project's folder back; no one else may.
 */
#[TestsRoute('POST', 'connections.projects.reattach')]
final class ReattachProjectFolderControllerProjectsReattachPostTest extends GuardedRouteEntryTestCase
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
            ->expects(ReattachProjectFolderCommand::class, ['projectId' => self::PROJECT])
            ->hiddenFrom('Member');
    }
}
