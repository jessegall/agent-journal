<?php

declare(strict_types=1);

namespace Tests\Deprecated\Hooks;

use App\Agents\Inputs\ToolFinished;
use App\Deprecated\Drivers\Claude\ClaudeAdapter;
use App\Deprecated\Drivers\Hooks\Dtos\HookPayload;
use App\Deprecated\Drivers\Hooks\Enums\HookEvent;
use App\Deprecated\Drivers\Hooks\Enums\ToolOutcome;
use App\Deprecated\Drivers\Hooks\GuardedCall;
use App\Deprecated\Support\Inputs\Data\HookIdentity;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsHook;
use Tests\Deprecated\Support\ProgramFixture;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;

/**
 * Claude Code's hook after a tool, played from its recorded payloads, is replied to whatever shape the tool's response
 * has: Claude Code sends it as an object, for a shell command and a loaded skill alike.
 */
#[TestsHook(ClaudeAdapter::PROTOCOL, HookEvent::PostToolUse)]
final class ClaudeAdapterPostToolUseTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['agent_stacks', 'hook_calls'];

    private const string ROUTE = 'hooks.reply';

    public function test_a_finished_shell_command_with_its_response_object_is_replied_to(): void
    {
        $this->playRecording('tool finished');
    }

    public function test_a_loaded_skill_with_its_response_object_is_replied_to(): void
    {
        $this->playRecording('skill loaded');
    }

    public function test_a_skill_call_without_its_recorded_response_has_an_unknown_outcome(): void
    {
        $recorded = ProgramFixture::load('ClaudeCode')->sentPayload('skill loaded');
        unset($recorded['tool_response']);
        $payload = HookPayload::from($recorded);
        $hook = new HookIdentity(TestId::of(1), TestId::of(2), 'hook', 'digest');

        $call = $this->journal->service(ClaudeAdapter::class)->callFor($payload, $hook);

        $this->assertInstanceOf(GuardedCall::class, $call);
        $this->assertInstanceOf(ToolFinished::class, $call->input);
        $this->assertSame(ToolOutcome::Unknown, $call->input->finishedTool->outcome);
    }

    private function playRecording(string $recording): void
    {
        $this->journal->owner()->agent('Lead');
        $payload = ProgramFixture::load('ClaudeCode')->sentPayload($recording);
        $target = route(self::ROUTE, ['driver' => ClaudeAdapter::PROTOCOL], false);

        $response = $this->journal->agentCall('Lead', 'POST', $target, $payload);

        $response->assertOk()->assertJsonPath('exitCode', 0);
    }
}
