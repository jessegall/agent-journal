<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Setups;

use App\Deprecated\Setups\Commands\CompleteSetup\CompleteSetupCommand;
use App\Deprecated\Setups\Commands\EnterSetups\EnterSetupsCommand;
use App\Deprecated\Setups\Models\SetupRun;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner finishes a setup.
 */
#[TestsRoute('POST', 'setups.finish')]
final class CompleteSetupControllerFinishPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member')->asOwner(new EnterSetupsCommand());
        $run = SetupRun::query()->acrossActors()->firstOrFail();

        return RouteCall::as(Caller::User)
            ->parameters(['run' => $run->id])
            ->payload(['revision' => 1])
            ->expects(CompleteSetupCommand::class, ['runId' => $run->id, 'revision' => 1])
            ->hiddenFrom('Member');
    }
}
