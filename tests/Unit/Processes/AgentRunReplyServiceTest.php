<?php

declare(strict_types=1);

namespace Tests\Unit\Processes;

use App\Processes\AgentRunReplyService;
use PHPUnit\Framework\TestCase;

/**
 * A reply's output keeps its newest lines, escapes control bytes before it is cut, stays inside its byte budget and
 * never splits a character.
 */
final class AgentRunReplyServiceTest extends TestCase
{
    public function test_only_the_newest_lines_are_shown(): void
    {
        $lines = array_map(fn (int $line) => "line {$line}", range(1, 30));

        $preview = new AgentRunReplyService()->preview(implode("\n", $lines)."\n");

        $this->assertSame(array_slice($lines, -AgentRunReplyService::LINE_LIMIT), explode("\n", $preview));
    }

    public function test_escaped_control_bytes_never_push_the_reply_past_its_budget(): void
    {
        $preview = new AgentRunReplyService()->preview(str_repeat("\x1b", 8000));

        $this->assertLessThanOrEqual(
            AgentRunReplyService::BYTE_LIMIT - AgentRunReplyService::ENVELOPE_BYTE_LIMIT,
            strlen($preview),
        );
        $this->assertStringNotContainsString("\x1b", $preview);
    }

    public function test_a_cut_never_splits_a_character(): void
    {
        $preview = new AgentRunReplyService()->preview(str_repeat('é', 5000));

        $this->assertTrue(mb_check_encoding($preview, 'UTF-8'));
        $this->assertLessThanOrEqual(AgentRunReplyService::BYTE_LIMIT, strlen($preview));
    }
}
