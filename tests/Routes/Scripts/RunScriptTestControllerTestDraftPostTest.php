<?php

declare(strict_types=1);

namespace Tests\Routes\Scripts;

use App\Scripts\Commands\RunScriptTest\RunScriptTestCommand;
use App\Scripts\Data\ScriptScenario;
use App\Scripts\Data\ScriptScenarioStep;
use App\Scripts\Resources\ScriptTestRunResource;
use Illuminate\Support\Str;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

#[TestsRoute('POST', 'scripts.test-draft')]
final class RunScriptTestControllerTestDraftPostTest extends GuardedRouteEntryTestCase
{
    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');
        $scenario = new ScriptScenario('claude-code', [new ScriptScenarioStep('prompt')]);
        $run = new ScriptTestRunResource((string) Str::ulid(), 0, 1, '', 'owner', false, $scenario, '/unused', []);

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
