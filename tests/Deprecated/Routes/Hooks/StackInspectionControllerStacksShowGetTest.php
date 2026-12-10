<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Hooks;

use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A signed-in user inspects the hook stack of one agent's session: nothing is sent on.
 */
#[TestsRoute('GET', 'hooks.stacks.show')]
final class StackInspectionControllerStacksShowGetTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $start = $journal->owner()->signedStart('Writer');

        return RouteCall::as(Caller::User)->parameters([
            'agentId' => $start->agent->id,
            'sessionId' => $start->session->id,
        ]);
    }
}
