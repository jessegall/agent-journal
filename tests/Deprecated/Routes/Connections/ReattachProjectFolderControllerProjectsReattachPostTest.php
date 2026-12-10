<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Connections;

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
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member')->project('Manual');
        $project = $journal->projectCalled('Manual');

        return RouteCall::as(Caller::User)
            ->parameters(['project' => $project->id])
            ->payload([])
            ->expects(ReattachProjectFolderCommand::class, ['projectId' => $project->id])
            ->hiddenFrom('Member');
    }
}
