<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Setups;

use App\Deprecated\Setups\Commands\DismissSetup\DismissSetupCommand;
use App\Deprecated\Setups\Commands\EnterSetups\EnterSetupsCommand;
use App\Deprecated\Setups\Models\SetupRun;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner sets a setup run aside.
 */
#[TestsRoute('POST', 'setups.dismiss')]
final class DismissSetupControllerDismissPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member')->asOwner(new EnterSetupsCommand());
        $run = SetupRun::query()->acrossActors()->firstOrFail();

        return RouteCall::as(Caller::User)
            ->parameters(['run' => $run->id])
            ->payload(['revision' => 1])
            ->expects(DismissSetupCommand::class, ['runId' => $run->id, 'revision' => 1])
            ->hiddenFrom('Member');
    }
}
