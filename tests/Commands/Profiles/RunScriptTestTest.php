<?php

declare(strict_types=1);

namespace Tests\Commands\Profiles;

use App\Profiles\Data\ProfileKey;
use App\Scripts\Commands\RunScriptTest\RunScriptTestCommand;
use App\Scripts\Data\ScriptScenario;
use App\Scripts\Data\ScriptScenarioResponse;
use App\Scripts\Data\ScriptScenarioStep;
use App\Scripts\Data\ScriptTestAnswer;
use App\Scripts\Data\ScriptTestReceipt;
use App\Scripts\Jobs\AdvanceScriptTest;
use App\Scripts\Models\ScriptTestRun;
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
        $this->journal->owner()->installProfiles();
        $scenario = new ScriptScenario('claude-code', [
            new ScriptScenarioStep('prompt', '{"prompt":"Review the working draft"}'),
            new ScriptScenarioStep('stop', commandResults: [new ScriptScenarioResponse('check-workspace', false)]),
        ]);

        $run = $this->journal->asOwner(new RunScriptTestCommand(ProfileKey::fromString('agent'), 0, $scenario));

        $this->assertSame(0, $run->workingVersion);
        $this->assertSame(2, $run->stepCount);
        $this->assertSame('Review the working draft', $run->scenario->steps[0]->payloadFields()['prompt']);
        $this->assertFalse($run->scenario->steps[1]->responseToCommand('check-workspace'));
    }

    public function test_a_completed_step_keeps_its_receipt_and_resumes_at_the_next_ordinal(): void
    {
        Queue::fake([AdvanceScriptTest::class]);
        $this->journal->owner()->installProfiles();
        $scenario = new ScriptScenario('claude-code', [
            new ScriptScenarioStep('stop'),
            new ScriptScenarioStep('prompt'),
        ]);
        $resource = $this->journal->asOwner(new RunScriptTestCommand(ProfileKey::fromString('agent'), 0, $scenario));
        $run = ScriptTestRun::findLockedById($resource->id);
        $target = $run->frame->target();
        $receipt = new ScriptTestReceipt('check-workspace', '{}', true, false);
        $answer = new ScriptTestAnswer(1, 'STOP', ['check-workspace'], [], '', '', 0, false, 2, [$receipt]);

        $run->advance($answer);

        $stored = ScriptTestRun::findLockedById($resource->id);
        $this->assertTrue($target->isSameAs($stored->frame->target()));
        $this->assertSame(2, $stored->frame->nextOrdinal);
        $this->assertSame('STOP', $stored->frame->lastTrigger);
        $this->assertSame($receipt->toArray(), $stored->asResource()->answers[0]->receipts[0]->toArray());
    }
}
