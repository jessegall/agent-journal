<?php

declare(strict_types=1);

namespace Tests\Routes\Connections;

use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('GET', 'connections.projects')]
final class ProjectsGetTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member')->project('Docs')->project('Shop')->idleAgent('Reader', project: 'Shop');

        return RouteCall::as(Caller::User)
            ->query(['project' => $journal->projectCalled('Docs')->id, 'shown' => $journal->projectCalled('Shop')->id])
            ->hiddenFrom('Member');
    }
}
