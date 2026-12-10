<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Agents;

use App\Agents\Commands\SwitchAgent\SwitchAgentCommand;
use App\Drivers\DriverKey;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner moves the agent to another driver, account or model.
 */
#[TestsRoute('POST', 'agents.switch')]
final class SwitchAgentControllerSwitchPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $agent = $journal->owner()->createAgent('Main');
        $account = $journal->createAccount('Home', 'codex');

        return RouteCall::as(Caller::User)
            ->parameters(['agent' => $agent->id])
            ->payload(['driver' => 'codex', 'accountId' => $account->id, 'model' => 'gpt-6-luna'])
            ->expects(SwitchAgentCommand::class, [
                'agentId' => $agent->id,
                'driver' => DriverKey::fromString('codex'),
                'accountId' => $account->id,
                'model' => 'gpt-6-luna',
            ]);
    }
}
