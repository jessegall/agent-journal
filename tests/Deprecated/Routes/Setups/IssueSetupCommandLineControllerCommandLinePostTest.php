<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\Setups;

use App\Deprecated\Projects\Models\ProjectExportAttempt;
use App\Deprecated\Setups\Commands\EnterSetups\EnterSetupsCommand;
use App\Deprecated\Setups\Commands\IssueSetupCommandLine\IssueSetupCommandLineCommand;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Support\Data\RecordIdentity;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'setups.command-line')]
final class IssueSetupCommandLineControllerCommandLinePostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member')->asOwner(new EnterSetupsCommand());
        $run = SetupRun::query()->acrossActors()->firstOrFail();

        return RouteCall::as(Caller::User)
            ->parameters(['run' => $run->id])
            ->payload(['revision' => 2])
            ->expects(IssueSetupCommandLineCommand::class, ['runId' => $run->id, 'revision' => 2])
            ->reply(IssueSetupCommandLineCommand::class, RecordIdentity::read(new ProjectExportAttempt()->getMorphClass(), '01jd8x0g9m3qz6v4k2t7r5w1ca'))
            ->hiddenFrom('Member');
    }
}
