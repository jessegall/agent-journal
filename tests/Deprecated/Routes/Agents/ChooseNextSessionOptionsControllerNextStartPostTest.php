<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Agents;

use App\Agents\Commands\ChooseNextSessionOptions\ChooseNextSessionOptionsCommand;
use App\Agents\Dtos\SelectedAccount;
use App\Drivers\DriverKey;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'agents.next-start')]
final class ChooseNextSessionOptionsControllerNextStartPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $agent = $journal->owner()->createAgent('Main');
        $account = $journal->createAccount('Home', 'codex');
        $driver = DriverKey::fromString('codex');
        $choice = new SelectedAccount($account->id, 1);

        return RouteCall::as(Caller::User)
            ->parameters(['agent' => $agent->id])
            ->payload([
                'driver' => 'codex',
                'accountId' => $account->id,
                'accountRevision' => 1,
                'model' => 'gpt-6-luna',
            ])
            ->expects(ChooseNextSessionOptionsCommand::class, [
                'agentId' => $agent->id,
                'driver' => $driver,
                'account' => $choice,
                'model' => 'gpt-6-luna',
            ]);
    }
}
