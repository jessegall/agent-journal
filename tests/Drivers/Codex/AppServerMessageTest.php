<?php

declare(strict_types=1);

namespace Tests\Drivers\Codex;

use App\Drivers\Codex\AppServerMessage;
use App\Drivers\JsonLine;
use App\Engine\Drivers\Enums\DriverTextType;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AppServerMessage::class)]
final class AppServerMessageTest extends EngineTestCase
{
    public function test_context_usage_preserves_zero_but_omits_a_missing_count(): void
    {
        $usage = ['modelContextWindow' => 100_000];
        $missing = JsonLine::fromArray(['params' => ['tokenUsage' => $usage]]);

        $usage['last'] = ['totalTokens' => 0];
        $zero = JsonLine::fromArray(['params' => ['tokenUsage' => $usage]]);

        $this->assertTrue(AppServerMessage::of($missing)->contextUsage()->isEmpty());
        $this->assertSame(0, AppServerMessage::of($zero)->contextUsage()->get()->percent());
    }

    public function test_codex_reasoning_starts_a_thinking_text_and_its_summary_adds_words_to_it(): void
    {
        $started = AppServerMessage::of(JsonLine::fromArray([
            'method' => 'item/started',
            'params' => ['item' => ['type' => 'reasoning', 'id' => 'r1']],
        ]));
        $words = AppServerMessage::of(JsonLine::fromArray([
            'method' => 'item/reasoning/summaryTextDelta',
            'params' => ['delta' => 'Looking at the files'],
        ]));

        $this->assertSame(DriverTextType::Thinking, $started->startedText()->get());
        $this->assertSame('Looking at the files', $words->addedWords()->get());
    }

    /**
     * @param  array<string, mixed>  $outcome
     * @param  string  $reason
     */
    #[TestWith([['error' => ['message' => 'The shelf is closed.'], 'result' => null], 'The shelf is closed.'])]
    #[TestWith([['error' => null, 'result' => ['content' => [['type' => 'text', 'text' => 'No box.']]]], 'No box.'])]
    #[TestWith([['error' => null, 'result' => null], ''])]
    public function test_a_tool_of_a_server_that_failed_is_named_with_its_call_and_why(
        array $outcome,
        string $reason,
    ): void {
        $failure = self::endOfServerTool(['status' => 'failed', ...$outcome])->toolFailure()->get();

        $this->assertSame('mcp__shelf__find_box', $failure->toolName);
        $this->assertSame('call-1', $failure->callId);
        $this->assertSame($reason, $failure->output);
    }

    public function test_a_tool_of_a_server_that_succeeded_is_no_failure(): void
    {
        $this->assertTrue(self::endOfServerTool(['status' => 'completed'])->toolFailure()->isEmpty());
    }

    /**
     * The end of a tool of a server, as the schema of Codex 0.180.0 describes it.
     *
     * @param  array<string, mixed>  $values
     * @return AppServerMessage
     */
    private static function endOfServerTool(array $values): AppServerMessage
    {
        $item = [
            'type' => 'mcpToolCall',
            'id' => 'call-1',
            'server' => 'shelf',
            'tool' => 'find_box',
            'arguments' => ['number' => 7],
            ...$values,
        ];

        return AppServerMessage::of(JsonLine::fromArray([
            'method' => 'item/completed',
            'params' => ['threadId' => 't1', 'turnId' => 'u1', 'completedAtMs' => 1, 'item' => $item],
        ]));
    }
}
