<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Agents;

use App\Agents\Commands\ChangeAgentRunSettings\ChangeAgentRunSettingsCommand;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner picks another effort for the agent's running session.
 */
#[TestsRoute('POST', 'agents.effort')]
final class ChangeAgentEffortControllerEffortPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $agent = $journal->owner()->createAgent('Main');
        $sessionId = $journal->sessionOf('Main')->id;

        return RouteCall::as(Caller::User)
            ->parameters(['agent' => $agent->id])
            ->payload(['sessionId' => $sessionId, 'effort' => 'high'])
            ->expects(ChangeAgentRunSettingsCommand::class, [
                'sessionId' => $sessionId,
                'effort' => 'high',
            ]);
    }
}
