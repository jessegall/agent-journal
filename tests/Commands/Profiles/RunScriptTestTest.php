<?php

declare(strict_types=1);

namespace Tests\Commands\Profiles;

use App\Profiles\Data\ProfileKey;
use App\Scripts\Commands\RunScriptTest\RunScriptTestCommand;
use App\Scripts\Data\ScriptScenario;
use App\Scripts\Data\ScriptScenarioResponse;
use App\Scripts\Data\ScriptScenarioStep;
use App\Scripts\Data\ScriptTestResult;
use App\Scripts\Data\ScriptTestReceipt;
use App\Scripts\Jobs\AdvanceScriptTest;
use Illuminate\Support\Facades\Queue;
use Tests\Support\Entries\Attributes\TestsCommand;
use Tests\Support\RefreshHookDatabase;
use Tests\TestCase;

#[TestsCommand(RunScriptTestCommand::class)]
final class RunScriptTestTest extends TestCase
{
    use RefreshHookDatabase;

    public function test_an_accepted_run_keeps_the_working_version_and_fixture_order(): void
    {
        Queue::fake([AdvanceScriptTest::class]);
        $this->journal->owner()->installProfiles();
        $prompt = 'Review the working draft';
        $payload = json_encode(['prompt' => $prompt], JSON_THROW_ON_ERROR);
        $scenario = new ScriptScenario('claude-code', [
            new ScriptScenarioStep('prompt', $payload),
            new ScriptScenarioStep('stop', commandResults: [new ScriptScenarioResponse('check-workspace', false)]),
        ]);

        $run = $this->journal->asOwner(new RunScriptTestCommand(ProfileKey::fromString('agent'), 0, $scenario));

        $this->assertSame(0, $run->workingVersion);
        $this->assertSame(2, $run->stepCount);
        $this->assertSame($prompt, $run->scenario->steps[0]->payloadFields()['prompt']);
        $this->assertFalse($run->scenario->steps[1]->responseToCommand('check-workspace'));
    }

    public function test_a_stored_result_keeps_a_false_command_response(): void
    {
        $receipt = new ScriptTestReceipt('check-workspace', '{}', true, false);
        $result = new ScriptTestResult(1, 'STOP', ['check-workspace'], [], '', '', 0, false, 2, [$receipt]);
        $stored = ScriptTestResult::from($result->toArray());

        $this->assertSame($receipt->toArray(), $stored->receipts[0]->toArray());
    }
}
