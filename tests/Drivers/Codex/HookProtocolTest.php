<?php

declare(strict_types=1);

namespace Tests\Drivers\Codex;

use App\Drivers\Codex\HookProtocol;
use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;

#[Tests(HookProtocol::class)]
final class HookProtocolTest extends EngineTestCase
{
    public function test_each_tool_says_what_it_does_as_recorded_from_codex(): void
    {
        $hooks = new HookProtocol();
        $types = [];

        foreach (['apply_patch', 'Bash', 'mcp__journal__memory_weigh', 'web_search'] as $toolName) {
            $types[$toolName] = $hooks->callOf(['hook_event_name' => 'PreToolUse', 'tool_name' => $toolName])->toolType;
        }

        $this->assertSame([
            'apply_patch' => ToolType::Write,
            'Bash' => ToolType::Shell,
            'mcp__journal__memory_weigh' => ToolType::Journal,
            'web_search' => ToolType::Other,
        ], $types);
    }
}
