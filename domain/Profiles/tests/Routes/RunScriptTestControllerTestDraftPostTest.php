<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use Domain\Profiles\Commands\RunScriptTest\RunScriptTestCommand;
use Domain\Scripts\Data\ScriptTestRunReceipt;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'scripts.test-draft')]
final class RunScriptTestControllerTestDraftPostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class);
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
