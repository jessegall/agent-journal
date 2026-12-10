<?php

declare(strict_types=1);

namespace Tests\Drivers\Claude;

use App\Drivers\Claude\Hooks;
use App\Engine\Drivers\Enums\HookDecision;
use App\Engine\Drivers\HookAnswer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use PhpOption\Some;

#[Tests(Hooks::class)]
final class HooksTest extends EngineTestCase
{
    public function test_a_denied_tool_ends_with_two_and_its_reason(): void
    {
        $hooks = new Hooks();
        $call = $hooks->callOf(['hook_event_name' => 'PreToolUse', 'tool_name' => 'Bash']);

        $reply = $hooks->replyOf($call, new HookAnswer(HookDecision::Deny, Some::create('No shell here')));

        $this->assertSame(['stdout' => '', 'stderr' => 'No shell here', 'exitCode' => 2], $reply);
    }

    public function test_context_lines_go_to_standard_output(): void
    {
        $hooks = new Hooks();
        $call = $hooks->callOf(['hook_event_name' => 'UserPromptSubmit']);

        $reply = $hooks->replyOf($call, HookAnswer::neutral('Read message 3'));

        $this->assertSame(['stdout' => 'Read message 3', 'stderr' => '', 'exitCode' => 0], $reply);
    }
}
