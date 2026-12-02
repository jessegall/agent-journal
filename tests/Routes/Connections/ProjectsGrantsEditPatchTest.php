<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use App\Agents\Enums\ProjectAccessSetting;
use App\Projects\Commands\EditProjectGrant\EditProjectGrantCommand;
use App\Projects\Enums\WorkspaceMode;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner sets one agent's access to a project; no one else may.
 */
#[TestsRoute('PATCH', 'connections.projects.grants.edit')]
final class ProjectsGrantsEditPatchTest extends GuardedRouteEntryTestCase
{
    private const string PROJECT = '01m7y41pesrb3jvbxmhd5ssfer';

    private const string AGENT = '01m7y41pesrb3jvbxmhd5ssfes';

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters(['project' => self::PROJECT, 'agent' => self::AGENT])
            ->payload(['access' => 'read_only'])
            ->expects(EditProjectGrantCommand::class, [
                'projectId' => self::PROJECT,
                'agentId' => self::AGENT,
                'access' => ProjectAccessSetting::ReadOnly,
                'mode' => WorkspaceMode::Direct,
            ])
            ->hiddenFrom('Member');
    }
}
