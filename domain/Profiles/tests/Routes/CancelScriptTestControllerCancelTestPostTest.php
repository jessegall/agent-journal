<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use Domain\Profiles\Commands\CancelScriptTest\CancelScriptTestCommand;
use Illuminate\Support\Str;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'scripts.cancel-test')]
final class CancelScriptTestControllerCancelTestPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');
        $run = strtolower((string) Str::ulid());

        return RouteCall::as(Caller::User)
            ->parameters(['profile' => 'agent', 'run' => $run])
            ->expects(CancelScriptTestCommand::class, ['runId' => $run])
            ->hiddenFrom('Member');
    }
}
