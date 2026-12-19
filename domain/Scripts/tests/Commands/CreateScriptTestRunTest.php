<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\CreateScriptTestRun\CreateScriptTestRunCommand;
use Domain\Scripts\Data\CreateScriptTestRunData;
use Domain\Scripts\Enums\ScriptTestOutcome;
use Domain\Scripts\Events\ScriptTestRunCreated;
use Domain\Scripts\Exceptions\ScriptRefused;
use Domain\Scripts\Tests\Support\SeedsScripts;

#[CommandTest(CreateScriptTestRunCommand::class)]
final class CreateScriptTestRunTest extends EngineTestCase
{
    use SeedsScripts;

    /**
     * The closing words.
     */
    private const string CLOSING_WORDS = 'done';

    public function test_each_case_keeps_what_the_script_did_and_whether_that_was_expected(): void
    {
        $this->actor();

        $this->recordEvents();

        $run = $this->testRunOf($this->script(), [$this->greetingCase(), $this->failingCase()]);

        [$greeted, $held] = $run->results;

        $this->assertSame(1, $run->passed);
        $this->assertSame([self::GREETING], $greeted->outputs);
        $this->assertSame([4], $greeted->lines);
        $this->assertSame(ScriptTestOutcome::Refusal, $held->outcome);
        $this->assertFalse($held->hasPassed);
        $this->assertRaised(ScriptTestRunCreated::class);
    }

    public function test_a_command_the_script_dispatches_is_noted_and_not_run(): void
    {
        $this->actor();

        $case = $this->stopCase('Agent', 'CreateMessage');

        $run = $this->testRunOf($this->script(), [$case]);

        $this->assertSame(['CreateMessage'], $run->results[0]->commands);
        $this->assertSame(1, $run->passed);
        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_the_expected_text_may_stand_in_a_value_of_a_command(): void
    {
        $this->actor();

        $case = $this->stopCase('Agent', self::CLOSING_WORDS);

        $this->assertSame(1, $this->testRunOf($this->script(), [$case])->passed);
    }

    public function test_a_handler_is_left_alone_for_an_actor_outside_its_scope(): void
    {
        $this->actor();

        $run = $this->testRunOf($this->script(), [$this->stopCase('User'), $this->stopCase('Agent')]);

        [$outside, $inside] = $run->results;

        $this->assertSame(ScriptTestOutcome::Nothing, $outside->outcome);
        $this->assertSame(['CreateMessage'], $inside->commands);
    }

    public function test_an_empty_expected_text_counts_as_left_out(): void
    {
        $this->actor();

        $script = $this->script();
        $left = $this->testRunOf($script, [$this->failingCase()]);

        $empty = $this->testRunOf($script, [[
            ...$this->failingCase(),
            'expectedText' => '',
        ]]);

        $expectations = [$left->results[0]->case->expectation(), $empty->results[0]->case->expectation()];

        $this->assertSame($expectations[0], $expectations[1]);
    }

    public function test_the_text_on_screen_runs_and_each_run_gets_the_sequence_number(): void
    {
        $this->actor();

        $script = $this->script();
        $first = $this->testRunOf($script, [$this->greetingCase()]);

        $data = CreateScriptTestRunData::new(
            [$this->greetingCase()],
            "ON Journal.Agents.Hooks.StopRequested AS hook\n  SEND \"Bye.\"\nEND\n",
        );

        $second = $this->dispatch(new CreateScriptTestRunCommand($script->id, $data));

        $this->assertSame([1, 2], [$first->number, $second->number]);
        $this->assertSame([1, 0], [$first->passed, $second->passed]);
        $this->assertSame(ScriptTestOutcome::Nothing, $second->results[0]->outcome);
    }

    public function test_a_text_on_screen_that_does_not_compile_is_refused(): void
    {
        $this->actor();

        $script = $this->script();

        $data = CreateScriptTestRunData::new([$this->greetingCase()], "ON Nowhere AS event\nEND\n");

        $this->assertThrows(
            fn () => $this->dispatch(new CreateScriptTestRunCommand($script->id, $data)),
            ScriptRefused::class,
        );

        $this->assertDatabaseCount('script_test_runs', 0);
    }

    /**
     * A case of an agent or user that stops with the closing words, expecting the text in what the script gives.
     *
     * @param  string  $actorType
     * @param  string  $expectedText
     * @return array<string, mixed>
     */
    private function stopCase(string $actorType, string $expectedText = 'CreateMessage'): array
    {
        return [
            'trigger' => 'Journal.Agents.Hooks.StopRequested',
            'situation' => 'a finished stop',
            'actorType' => $actorType,
            'expected' => 'output',
            'expectedText' => $expectedText,
            'values' => ['closingWords' => self::CLOSING_WORDS],
        ];
    }
}
