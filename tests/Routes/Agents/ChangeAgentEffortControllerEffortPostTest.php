<?php

declare(strict_types=1);

namespace Tests\Routes\Agents;

use App\Agents\Commands\ChangeAgentRunSettings\ChangeAgentRunSettingsCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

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
                'agentId' => $agent->id,
                'sessionId' => $sessionId,
                'effort' => 'high',
            ]);
    }
}
