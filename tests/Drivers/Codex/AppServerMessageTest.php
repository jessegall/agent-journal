<?php

declare(strict_types=1);

namespace Tests\Drivers\Codex;

use App\Drivers\Codex\AppServerMessage;
use App\Drivers\JsonLine;
use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Drivers\Enums\ProviderTrouble;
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

    /**
     * @param  string|array<string, array<string, int|null>>|null  $info
     * @param  ProviderTrouble  $trouble
     */
    #[TestWith(['serverOverloaded', ProviderTrouble::Overloaded])]
    #[TestWith([['httpConnectionFailed' => ['httpStatusCode' => 503]], ProviderTrouble::Overloaded])]
    #[TestWith([['responseStreamConnectionFailed' => ['httpStatusCode' => 429]], ProviderTrouble::TooManyRequests])]
    #[TestWith([['responseStreamDisconnected' => ['httpStatusCode' => null]], ProviderTrouble::Unreachable])]
    #[TestWith([null, ProviderTrouble::Unreachable])]
    public function test_a_request_codex_tries_again_says_what_is_wrong_with_the_provider(
        string|array|null $info,
        ProviderTrouble $trouble,
    ): void {
        $error = ['message' => 'Reconnecting... 1/5', 'codexErrorInfo' => $info];

        $refused = AppServerMessage::of(JsonLine::fromArray([
            'method' => 'error',
            'params' => ['threadId' => 't1', 'turnId' => 'u1', 'willRetry' => true, 'error' => $error],
        ]));

        $this->assertSame($trouble, $refused->refusal()->get());
    }

    public function test_a_turn_codex_calls_unauthorized_is_a_refused_sign_in(): void
    {
        $ended = static fn (string $status, string $info): AppServerMessage => AppServerMessage::of(JsonLine::fromArray([
            'method' => 'turn/completed',
            'params' => ['turn' => ['status' => $status, 'error' => ['message' => 'No.', 'codexErrorInfo' => $info]]],
        ]));

        $this->assertTrue($ended('failed', 'unauthorized')->isSignInRefused());
        $this->assertFalse($ended('failed', 'usageLimitExceeded')->isSignInRefused());
    }

    public function test_a_turn_that_failed_on_something_else_than_the_provider_is_no_trouble_of_it(): void
    {
        $failedOn = static fn (string $info): AppServerMessage => AppServerMessage::of(JsonLine::fromArray([
            'method' => 'turn/completed',
            'params' => ['turn' => ['status' => 'failed', 'error' => ['message' => 'No.', 'codexErrorInfo' => $info]]],
        ]));

        $this->assertTrue($failedOn('usageLimitExceeded')->turnTrouble()->isEmpty());
        $this->assertSame(ProviderTrouble::Overloaded, $failedOn('serverOverloaded')->turnTrouble()->get());
    }

    public function test_a_limit_codex_names_after_a_model_counts_that_model_alone(): void
    {
        $limit = ['usedPercent' => 7, 'windowDurationMins' => 10080, 'resetsAt' => 4102444800];
        $modelsOf = static function (string|null $name) use ($limit): array {
            $message = AppServerMessage::of(JsonLine::fromArray([
                'method' => 'account/rateLimits/updated',
                'params' => ['rateLimits' => ['limitName' => $name, 'primary' => $limit]],
            ]));

            return array_map(
                static fn (UsageLimitData $reported): string => $reported->model->getOrElse('all'),
                $message->usageLimits(),
            );
        };

        $this->assertSame(['GPT-5.3-Codex-Spark'], $modelsOf('GPT-5.3-Codex-Spark'));
        $this->assertSame(['all'], $modelsOf(null));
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
