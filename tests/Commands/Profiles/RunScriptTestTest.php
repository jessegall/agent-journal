<?php

declare(strict_types=1);

namespace Tests\Commands\Profiles;

use App\Profiles\Data\ProfileKey;
use App\Scripts\Commands\RunScriptTest\RunScriptTestCommand;
use App\Scripts\Data\ScriptScenario;
use App\Scripts\Data\ScriptScenarioStep;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(RunScriptTestCommand::class)]
final class RunScriptTestTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_accepted_run_keeps_the_working_version_and_fixture_order(): void
    {
        $this->journal->owner()->installProfiles();
        $scenario = new ScriptScenario('claude-code', [
            new ScriptScenarioStep('prompt', []),
            new ScriptScenarioStep('stop', []),
        ]);

        $run = $this->journal->asOwner(new RunScriptTestCommand(ProfileKey::fromString('agent'), 0, $scenario));

        $this->assertSame(0, $run->workingVersion);
        $this->assertSame(2, $run->stepCount);
    }
}
