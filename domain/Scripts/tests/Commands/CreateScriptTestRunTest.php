<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\CreateScriptTestRun\CreateScriptTestRunCommand;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Enums\ScriptTestOutcome;
use Domain\Scripts\Events\ScriptTestRunCreated;
use Domain\Scripts\Exceptions\ScriptRefused;
use Domain\Scripts\Tests\Support\SeedsScripts;
use PhpOption\None;

#[Tests(CreateScriptTestRunCommand::class)]
final class CreateScriptTestRunTest extends EngineTestCase
{
    use SeedsScripts;

    public function test_each_case_keeps_what_the_script_did_and_whether_that_was_expected(): void
    {
        $this->actor();

        $this->recordEvents();

        $run = $this->testRunOf($this->script(), [$this->greetingCase(), $this->failingCase()]);

        [$greeted, $held] = $run->results;

        $this->assertSame(1, $run->passed);
        $this->assertSame([self::GREETING], $greeted->outputs);
        $this->assertSame([2], $greeted->lines);
        $this->assertSame(ScriptTestOutcome::Refusal, $held->outcome);
        $this->assertFalse($held->hasPassed);
        $this->assertRaised(ScriptTestRunCreated::class);
    }

    public function test_a_command_the_script_dispatches_is_noted_and_not_run(): void
    {
        $this->actor();

        $case = [
            'trigger' => 'Journal.Agents.Hooks.StopRequested',
            'situation' => 'a finished stop',
            'expected' => 'output',
            'expectedText' => 'CreateMessageCommand',
            'values' => [
                'closingWords' => 'done',
            ],
        ];

        $run = $this->testRunOf($this->script(), [$case]);

        $this->assertSame(['CreateMessageCommand'], $run->results[0]->commands);
        $this->assertSame(1, $run->passed);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_an_empty_expected_text_counts_as_left_out(): void
    {
        $this->actor();

        $script = $this->script();
        $left = $this->testRunOf($script, [$this->failingCase()]);

        $empty = $this->testRunOf($script, [[...$this->failingCase(), 'expectedText' => '']]);

        $expectations = [
            $left->results[0]->case->expectation(),
            $empty->results[0]->case->expectation(),
        ];

        $this->assertSame($expectations[0], $expectations[1]);
    }

    public function test_the_working_copy_runs_and_each_run_gets_the_next_number(): void
    {
        $this->actor();

        $script = $this->script();
        $first = $this->testRunOf($script, [$this->greetingCase()]);
        $data = UpdateScriptData::from(['workingCopy' => "ON Journal.Agents.Hooks.StopRequested\n  SEND \"Bye.\"\nEND\n"]);

        $this->dispatch(new UpdateScriptCommand($script->id, None::create(), $data));

        $second = $this->testRunOf($script, [$this->greetingCase()]);

        $this->assertSame([1, 2], [$first->number, $second->number]);
        $this->assertSame([1, 0], [$first->passed, $second->passed]);
        $this->assertSame(ScriptTestOutcome::Nothing, $second->results[0]->outcome);
    }

    public function test_a_working_copy_that_does_not_compile_is_refused(): void
    {
        $this->actor();

        $script = $this->script();

        $this->dispatch(new UpdateScriptCommand($script->id, None::create(), UpdateScriptData::from(['workingCopy' => "ON Nowhere\nEND\n"])));

        $this->assertThrows(fn () => $this->testRunOf($script, [$this->greetingCase()]), ScriptRefused::class);
        $this->assertDatabaseCount('script_test_runs', 0);
    }
}
