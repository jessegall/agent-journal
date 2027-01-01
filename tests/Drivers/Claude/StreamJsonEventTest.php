<?php

declare(strict_types=1);

namespace Tests\Drivers\Claude;

use App\Drivers\Claude\StreamJsonEvent;
use App\Drivers\JsonLine;
use App\Engine\Options\Option;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StreamJsonEvent::class)]
final class StreamJsonEventTest extends EngineTestCase
{
    public function test_context_usage_preserves_zero_but_omits_a_missing_count(): void
    {
        $model = 'claude-haiku';
        $resultLine = JsonLine::fromArray(['modelUsage' => [$model => ['contextWindow' => 100_000]]]);
        $resultEvent = new StreamJsonEvent($resultLine);

        $message = [
            'model' => $model,
            'usage' => [
                'input_tokens' => 0,
                'cache_creation_input_tokens' => 0,
                'cache_read_input_tokens' => 0,
            ],
        ];

        $missingLine = JsonLine::fromArray(['message' => $message]);

        $message['usage']['output_tokens'] = 0;

        $zeroLine = JsonLine::fromArray(['message' => $message]);

        $this->assertTrue(new StreamJsonEvent($missingLine)->contextUsageIn($resultEvent)->isEmpty());
        $this->assertSame(0, new StreamJsonEvent($zeroLine)->contextUsageIn($resultEvent)->get()->percent());
    }

    public function test_a_session_and_a_message_of_the_agent_name_the_model_and_nothing_else_does(): void
    {
        $start = [
            'type' => 'system',
            'subtype' => 'init',
            'model' => 'claude-opus-5-6',
        ];

        $answer = [
            'type' => 'assistant',
            'message' => ['model' => 'claude-sonnet-5-6'],
        ];

        $ofChild = [
            ...$answer,
            'parent_tool_use_id' => 'call-1',
        ];

        $written = [
            'type' => 'assistant',
            'message' => ['model' => '<synthetic>'],
        ];

        $this->assertSame('claude-opus-5-6', $this->modelOf($start)->get());
        $this->assertSame('claude-sonnet-5-6', $this->modelOf($answer)->get());
        $this->assertTrue($this->modelOf($ofChild)->isEmpty());
        $this->assertTrue($this->modelOf($written)->isEmpty());
    }

    /**
     * The model the event of these fields names.
     *
     * @param  array<string, mixed>  $fields
     * @return Option<string>
     */
    private function modelOf(array $fields): Option
    {
        return new StreamJsonEvent(JsonLine::fromArray($fields))->runningModel();
    }

    #[TestWith([['is_error' => true, 'api_error_status' => 401, 'result' => 'API Error: 401'], true])]
    #[TestWith([['is_error' => true, 'result' => 'Failed to authenticate. OAuth token has expired.'], true])]
    #[TestWith([['is_error' => true, 'api_error_status' => 529, 'result' => 'Overloaded'], false])]
    #[TestWith([['is_error' => false, 'result' => 'Failed to authenticate is what the log says.'], false])]
    public function test_a_result_says_whether_the_sign_in_was_refused(array $result, bool $isRefused): void
    {
        $event = StreamJsonEvent::of(JsonLine::fromArray(['type' => 'result', ...$result]));

        $this->assertSame($isRefused, $event->isSignInRefused());
    }
}
