<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Deprecated\Sessions\Support\StartProfileKey;
use Domain\Profiles\Commands\RunScriptTest\RunScriptTestCommand;
use Domain\Profiles\Tests\TestCase;
use Domain\Scripts\Data\ScriptScenario;
use Domain\Scripts\Data\ScriptScenarioResponse;
use Domain\Scripts\Data\ScriptScenarioStep;
use Domain\Scripts\Data\ScriptTestReceipt;
use Domain\Scripts\Data\ScriptTestResult;
use Domain\Scripts\Drivers\ScriptTest\ScriptTestDriver;
use Domain\Scripts\Enums\ScriptEffectType;
use Domain\Scripts\Jobs\AdvanceScriptTest;
use Domain\Scripts\Models\ScriptTestRun;
use Domain\Scripts\Support\ScriptExampleLibrary;
use Illuminate\Support\Facades\Queue;
use Tests\Deprecated\Support\Entries\Attributes\TestsCommand;
use Tests\Deprecated\Support\RefreshHookDatabase;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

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

        $receipt = $this->journal->asOwner(
            new RunScriptTestCommand(StartProfileKey::fromString('agent'), workingVersion: 0, scenario: $scenario),
        )->get();
        $run = ScriptTestRun::locked()->findOrFail($receipt->id)->asResource();

        $this->assertSame(0, $receipt->workingVersion);
        $this->assertCount(2, $run->scenario->steps);
        $this->assertSame($prompt, $run->scenario->steps[0]->payloadFields()['prompt']);
        $this->assertFalse($run->scenario->steps[1]->responseToCommand('check-workspace'));
    }

    #[TimeLimit(seconds: 30, reason: 'It compiles and rehearses each of the hundred shipped examples.')]
    public function test_every_shipped_example_compiles_and_rehearses_its_trace(): void
    {
        Queue::fake([AdvanceScriptTest::class]);
        $this->journal->owner()->installProfiles();
        $profile = StartProfileKey::fromString('agent');
        $examples = $this->app->make(ScriptExampleLibrary::class)->all();
        $driver = $this->app->make(ScriptTestDriver::class);

        $this->assertGreaterThanOrEqual(100, count($examples));
        $this->assertCount(count($examples), array_unique(array_column($examples, 'key')));
        $failures = [];

        foreach ($examples as $example) {
            $scenario = new ScriptScenario($example->scenario->protocol, $example->scenario->steps, $example->key);
            $receipt = $this->journal->asOwner(
                new RunScriptTestCommand($profile, workingVersion: 0, scenario: $scenario),
            )->get();
            $run = ScriptTestRun::locked()->findOrFail($receipt->id);
            $this->assertSame($example->source, $run->script_source->text, $example->key);

            foreach (array_keys($scenario->steps) as $index) {
                $result = $driver->runStep($run->stepInput($index));

                if (! $result->matches || $result->trace === []) {
                    $failures[] = $example->key.' '.$result->trigger.' '.json_encode($result, JSON_THROW_ON_ERROR);

                    continue;
                }

                $this->assertNotEmpty($result->trace, $example->key);
                $this->assertSame($result->trigger, $result->trace[0]->node, $example->key);
                $this->assertSame('start', $result->trace[0]->port, $example->key);
                $this->assertTraceEdges($result, $run);
            }
        }

        $this->assertSame([], $failures);
    }

    public function test_a_play_run_stages_an_inbox_message_without_requiring_a_simulated_reply(): void
    {
        Queue::fake([AdvanceScriptTest::class]);
        $this->journal->owner()->installProfiles();
        $profile = StartProfileKey::fromString('agent');
        $example = $this->app->make(ScriptExampleLibrary::class)->find('confirm-a-handover');
        $fixture = $example->scenario->steps[0];
        $step = new ScriptScenarioStep($fixture->trigger, $fixture->payload, expectsOutcome: false);
        $scenario = new ScriptScenario($example->scenario->protocol, [$step], $example->key);
        $receipt = $this->journal->asOwner(
            new RunScriptTestCommand($profile, workingVersion: 0, scenario: $scenario),
        )->get();
        $run = ScriptTestRun::locked()->findOrFail($receipt->id);
        $result = $this->app->make(ScriptTestDriver::class)->runStep($run->stepInput(0));
        $stored = ScriptTestResult::from($result->toArray());

        $this->assertTrue($stored->matches);
        $this->assertNull($stored->receipts[0]->response);
        $this->assertSame(ScriptEffectType::Message, $stored->trace[2]->effects[0]->type);
        $this->assertSame('handover', $stored->trace[2]->effects[0]->inbox);
    }

    private function assertTraceEdges(ScriptTestResult $result, ScriptTestRun $run): void
    {
        foreach ($result->trace as $index => $step) {
            if ($step->port === 'start') {
                $this->assertSame($run->compiled->handlers[$step->node]->entry, $step->next);

                continue;
            }

            $previous = $result->trace[$index - 1];
            $this->assertSame($previous->next, $step->node);
            $instruction = $run->compiled->instructions[$step->node];

            if ($step->port !== null) {
                $this->assertSame($instruction->successors[$step->port], $step->next);
            }
        }
    }

    public function test_a_stored_result_keeps_a_false_command_response(): void
    {
        $receipt = new ScriptTestReceipt('check-workspace', '{}', true, false);
        $result = new ScriptTestResult(1, 'STOP', ['check-workspace'], [], '', '', 0, false, 2, [$receipt]);
        $stored = ScriptTestResult::from($result->toArray());

        $this->assertSame($receipt->toArray(), $stored->receipts[0]->toArray());
    }
}
