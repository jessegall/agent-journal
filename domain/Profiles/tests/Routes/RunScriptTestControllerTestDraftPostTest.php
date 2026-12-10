<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use Domain\Profiles\Commands\RunScriptTest\RunScriptTestCommand;
use Domain\Scripts\Data\ScriptTestRunReceipt;
use Illuminate\Support\Str;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'scripts.test-draft')]
final class RunScriptTestControllerTestDraftPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');
        $run = new ScriptTestRunReceipt((string) Str::ulid(), 0, false, []);

        return RouteCall::as(Caller::User)
            ->parameters(['profile' => 'agent'])
            ->payload([
                'workingVersion' => 0,
                'scenario' => [
                    'protocol' => 'claude-code',
                    'steps' => [['trigger' => 'prompt', 'payload' => '{}', 'expectedCommands' => [], 'expectedExit' => 0]],
                ],
            ])
            ->expects(RunScriptTestCommand::class)
            ->reply(RunScriptTestCommand::class, $run)
            ->hiddenFrom('Member');
    }
}
