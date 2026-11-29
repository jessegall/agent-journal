<?php

declare(strict_types=1);

namespace Tests\Routes\Agents;

use App\Agents\Commands\RetryFirstMessage\RetryFirstMessageCommand;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner has a new chat's failed first message sent again, once.
 */
#[TestsRoute('POST', 'agents.first-message.retry')]
final class FirstMessageRetryPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $agent = $journal->owner()->idleAgent('Writer')->agentCalled('Writer');

        return RouteCall::as(Caller::User)
            ->parameters([
                'agent' => $agent->id,
            ])
            ->reply(RetryFirstMessageCommand::class, null)
            ->expects(RetryFirstMessageCommand::class, [
                'agentId' => $agent->id,
            ]);
    }
}
