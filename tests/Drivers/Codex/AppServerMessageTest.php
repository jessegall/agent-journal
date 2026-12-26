<?php

declare(strict_types=1);

namespace Tests\Drivers\Codex;

use App\Drivers\Codex\AppServerMessage;
use App\Drivers\JsonLine;
use App\Engine\Drivers\Enums\DriverTextType;
use Tests\Support\Attributes\Tests;
use Tests\Support\EngineTestCase;

#[Tests(AppServerMessage::class)]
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
}
