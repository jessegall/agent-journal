<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\ShellCall;
use App\Engine\Options\None;
use App\Engine\Options\Some;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(HookCall::class)]
final class HookCallTest extends EngineTestCase
{
    private const string HOOK_ID = '01M9MCQ7XKAE84GJKJ86Z3DTG1';

    public function test_the_context_percent_is_the_tokens_in_use_of_the_window(): void
    {
        $call = $this->callWith([
            'journal_context_tokens' => 160_000,
            'journal_context_window' => 200_000,
        ]);

        $this->assertSame(80, $call->contextPercent()->get());
    }

    public function test_a_percent_the_driver_reported_comes_before_one_worked_out(): void
    {
        $call = $this->callWith([
            'journal_context_percent' => 42.5,
            'journal_context_tokens' => 160_000,
            'journal_context_window' => 200_000,
        ]);

        $this->assertSame(42, $call->contextPercent()->get());
    }

    public function test_a_call_without_a_window_has_no_context_percent(): void
    {
        $call = $this->callWith(['journal_context_tokens' => 160_000]);

        $this->assertTrue($call->contextPercent()->isEmpty());
    }

    public function test_a_context_is_full_at_the_size_the_driver_says_or_at_the_one_its_percent_means(): void
    {
        $said = $this->callWith(['journal_context_tokens' => 10_000, 'journal_context_window' => 800_000]);
        $workedOut = $this->callWith(['journal_context_tokens' => 200_000, 'journal_context_percent' => 50]);
        $unknown = $this->callWith(['journal_context_tokens' => 200_000, 'journal_context_percent' => 0]);

        $this->assertSame(800_000, $said->contextWindow()->get());
        $this->assertSame(400_000, $workedOut->contextWindow()->get());
        $this->assertTrue($workedOut->reportedWindow()->isEmpty());
        $this->assertTrue($unknown->contextWindow()->isEmpty());
    }

    public function test_a_text_written_before_the_moment_is_left_out_and_one_of_an_unknown_time_stays(): void
    {
        $this->freezeTime();

        $call = $this->callWith(['journal_texts' => [
            [
                'id' => 'old',
                'text' => 'The run before.',
                'secondsAgo' => 220,
            ],
            [
                'id' => 'new',
                'text' => 'I look.',
                'secondsAgo' => 10,
            ],
            [
                'id' => 'unknown',
                'text' => 'Some time.',
            ],
        ]]);

        $recent = $call->withoutTextsBefore(now()->subSeconds(60));

        $expected = [
            'new' => 'I look.',
            'unknown' => 'Some time.',
        ];

        $this->assertSame($expected, $recent->writtenTexts());
        $this->assertTrue($recent->writtenAt()->get()->equalTo(now()->subSeconds(10)));
        $this->assertSame($call, $call->withoutTextsBefore(now()->subSeconds(300)));
    }

    public function test_a_session_start_after_a_compaction_says_so(): void
    {
        $this->assertTrue($this->callWith(['source' => 'compact'])->isAfterCompaction());
        $this->assertFalse($this->callWith(['source' => 'startup'])->isAfterCompaction());
    }

    public function test_only_a_tool_of_the_journal_that_was_given_the_value_names_it(): void
    {
        $payload = ['tool_input' => ['inbox' => 'one', 'message' => 'two']];

        $this->assertTrue(new HookCall('PostToolUse', $payload, ToolType::Journal)->isJournalToolWith('two'));
        $this->assertFalse(new HookCall('PostToolUse', $payload, ToolType::Journal)->isJournalToolWith('three'));
        $this->assertFalse(new HookCall('PostToolUse', $payload, ToolType::Shell)->isJournalToolWith('two'));
        $this->assertFalse(new HookCall('PostToolUse', [], ToolType::Journal)->isJournalToolWith('two'));
    }

    public function test_a_driver_id_is_kept_as_given_and_a_blank_one_is_none(): void
    {
        $this->assertSame(' toolu 1 ', $this->callWith(['tool_use_id' => ' toolu 1 '])->toolUseId()->get());
        $this->assertTrue($this->callWith(['tool_use_id' => " \t"])->toolUseId()->isEmpty());
        $this->assertTrue($this->callWith(['tool_use_id' => 7])->toolUseId()->isEmpty());
        $this->assertTrue($this->callWith([])->toolUseId()->isEmpty());
    }

    public function test_a_shell_request_carries_the_journals_id_as_its_tool_call_id_and_a_finish_keeps_the_drivers(): void
    {
        $shellCall = new Some(ShellCall::requested('toolu_1', 'ls'));
        $request = new HookCall('PreToolUse', [], ToolType::Shell, toolName: new Some('Bash'), shellCall: $shellCall, toolSummary: None::create());
        $finish = new HookCall('PostToolUse', [], ToolType::Shell, toolName: new Some('Bash'), shellCall: $shellCall, toolSummary: None::create());

        $this->assertSame(self::HOOK_ID, $request->withHookId(self::HOOK_ID)->shellCall->get()->toolCallId->get());
        $this->assertSame('toolu_1', $finish->withHookId(self::HOOK_ID)->shellCall->get()->toolCallId->get());
        $this->assertSame(self::HOOK_ID, $finish->withHookId(self::HOOK_ID)->hookId->get());
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return HookCall
     */
    private function callWith(array $payload): HookCall
    {
        return new HookCall(
            'SessionStart',
            $payload,
            ToolType::Other,
            shellCall: None::create(),
            toolSummary: None::create(),
        );
    }
}
