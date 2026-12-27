<?php

declare(strict_types=1);

namespace Tests\Drivers\Claude;

use App\Drivers\Claude\StreamJsonEvent;
use App\Drivers\JsonLine;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(StreamJsonEvent::class)]
final class StreamJsonEventTest extends EngineTestCase
{
    public function test_context_usage_preserves_zero_but_omits_a_missing_count(): void
    {
        $model = 'claude-haiku';
        $result = JsonLine::fromArray(['modelUsage' => [$model => ['contextWindow' => 100_000]]]);
        $resultEvent = new StreamJsonEvent($result);

        $message = [
            'model' => $model,
            'usage' => [
                'input_tokens' => 0,
                'cache_creation_input_tokens' => 0,
                'cache_read_input_tokens' => 0,
            ],
        ];
        $missing = JsonLine::fromArray(['message' => $message]);

        $message['usage']['output_tokens'] = 0;
        $zero = JsonLine::fromArray(['message' => $message]);

        $this->assertTrue(new StreamJsonEvent($missing)->contextUsageIn($resultEvent)->isEmpty());
        $this->assertSame(0, new StreamJsonEvent($zero)->contextUsageIn($resultEvent)->get()->percent());
    }
}
