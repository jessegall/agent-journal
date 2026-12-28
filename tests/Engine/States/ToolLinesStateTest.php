<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StackWalk;
use App\Engine\States\ToolLinesState;
use App\Engine\States\WalkResult;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolLinesState::class)]
final class ToolLinesStateTest extends EngineTestCase
{
    public function test_the_next_tool_gives_the_lines_and_the_state_is_finished(): void
    {
        $state = self::stateWith([
            'one' => 'Two tasks wait.',
            'two' => 'A comment came in.',
        ]);

        $expected = implode("\n", $state->lines);

        $result = $this->walk($state, self::toolRequest());

        $this->assertSame($expected, $result->response()->context->get());
        $this->assertTrue($state->isFinished());
    }

    public function test_a_tool_that_got_its_response_before_lets_go_of_the_lines_it_gave_alone(): void
    {
        $state = self::stateWith([
            'one' => 'Two tasks wait.',
            'two' => 'A comment came in.',
        ]);

        $this->walk($state, self::toolRequest()->withGivenResponse(['one']));

        $this->assertSame(['two' => 'A comment came in.'], $state->lines);

        $this->walk($state, self::toolRequest()->withGivenResponse([]));

        $this->assertFalse($state->isFinished());
    }

    public function test_a_prompt_gives_the_lines_when_no_tool_came_after_them(): void
    {
        $state = self::stateWith(['one' => 'Two tasks wait.']);

        $result = $this->walk($state, HookCall::ofHookType(HookType::PromptSubmitted));

        $this->assertSame('Two tasks wait.', $result->response()->context->get());
        $this->assertTrue($state->isFinished());
    }

    public function test_a_stop_is_held_once_with_the_lines_of_the_last_tool(): void
    {
        $state = self::stateWith(['one' => 'Two tasks wait.']);

        $first = $this->walk($state, HookCall::ofHookType(HookType::StopRequested))->response();
        $second = $this->walk($state, HookCall::ofHookType(HookType::StopRequested))->response();

        $this->assertSame(HookDecision::Deny, $first->decision);
        $this->assertStringContainsString('Two tasks wait.', $first->reason->get());
        $this->assertSame(HookDecision::Neutral, $second->decision);
        $this->assertTrue($state->isFinished());
    }

    public function test_a_stop_and_a_prompt_give_only_the_lines_that_fit_and_the_others_wait(): void
    {
        $lines = [
            'one:0' => str_repeat('a', 4_000),
            'one:1' => str_repeat('b', 4_000),
            'two:0' => str_repeat('c', 4_000),
        ];

        foreach ([HookType::StopRequested, HookType::PromptSubmitted] as $hook) {
            $state = self::stateWith($lines);

            $response = $this->walk($state, HookCall::ofHookType($hook))->response();
            $given = $response->reason->getOrElse('').$response->context->getOrElse('');

            $this->assertStringContainsString($lines['one:1'], $given);
            $this->assertStringNotContainsString($lines['two:0'], $given);
            $this->assertSame(['two:0' => $lines['two:0']], $state->lines);
        }
    }

    public function test_the_states_of_an_agent_share_the_room_of_one_answer(): void
    {
        $lines = str_repeat('a', 5_000);
        $calls = [
            self::toolRequest(),
            HookCall::ofHookType(HookType::StopRequested),
            HookCall::ofHookType(HookType::PromptSubmitted),
        ];

        foreach ($calls as $call) {
            $first = self::stateWith(['one' => $lines]);
            $second = self::stateWith(['two' => str_repeat('b', 5_000)]);

            $response = $this->walkAll([$first, $second], $call)->response();
            $given = $response->reason->getOrElse('').$response->context->getOrElse('');

            $this->assertStringContainsString($lines, $given);
            $this->assertStringNotContainsString('bb', $given);
            $this->assertTrue($first->isFinished());
            $this->assertSame(['two'], array_keys($second->lines));

            $this->walkAll([$second], $call);

            $this->assertTrue($second->isFinished());
        }
    }

    public function test_an_agent_that_cannot_be_kept_at_work_gets_the_lines_with_its_next_prompt(): void
    {
        $state = self::stateWith(['one' => 'Two tasks wait.']);
        $stop = HookCall::ofHookType(HookType::StopRequested)->fromRun('run-1', canHoldStop: false);

        $this->assertSame(HookDecision::Neutral, $this->walk($state, $stop)->response()->decision);
        $this->assertSame(['one' => 'Two tasks wait.'], $state->lines);
    }

    public function test_the_lines_of_a_later_tool_come_after_those_that_wait(): void
    {
        $state = self::stateWith(['one' => 'Two tasks wait.']);

        $state->combine(self::stateWith(['two' => 'A comment came in.']));

        $this->assertSame([
            'one' => 'Two tasks wait.',
            'two' => 'A comment came in.',
        ], $state->lines);
    }

    /**
     * The state with the lines, by the id of the hook each came from.
     *
     * @param  array<string, string>  $lines
     * @return ToolLinesState
     */
    private static function stateWith(array $lines): ToolLinesState
    {
        $state = new ToolLinesState();

        $state->lines = $lines;

        return $state;
    }

    private static function toolRequest(): HookCall
    {
        return new HookCall(HookType::ToolRequested->value, [], ToolType::Write, toolName: new Some('Edit'));
    }

    /**
     * What the state alone gives for the call.
     */
    private function walk(ToolLinesState $state, HookCall $call): WalkResult
    {
        return $this->walkAll([$state], $call);
    }

    /**
     * The call as it walks down the states, the newest first.
     *
     * @param  list<ToolLinesState>  $states
     * @param  HookCall  $call
     * @return WalkResult
     */
    private function walkAll(array $states, HookCall $call): WalkResult
    {
        return $this->app->make(StackWalk::class)->requestStates($states, HookType::from($call->event), $call);
    }
}
