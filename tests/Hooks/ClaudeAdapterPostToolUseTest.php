<?php

declare(strict_types=1);

namespace Tests\Hooks;

use App\Drivers\Claude\ClaudeAdapter;
use App\Drivers\Hooks\Enums\HookEvent;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsHook;
use Tests\Support\ProgramFixture;
use Tests\TestCase;

/**
 * Claude Code's hook after a tool, played from its recorded payloads, is replied to whatever shape the tool's response
 * has: Claude Code sends it as an object, for a shell command and a loaded skill alike.
 */
#[TestsHook(ClaudeAdapter::PROTOCOL, HookEvent::PostToolUse)]
final class ClaudeAdapterPostToolUseTest extends TestCase
{
    use CommitsHookRecords;

    protected const array TABLES = ['agent_stacks', 'hook_calls'];

    private const string ROUTE = 'hooks.answer';

    public function test_a_finished_shell_command_with_its_response_object_is_replied_to(): void
    {
        $this->playRecording('tool finished');
    }

    public function test_a_loaded_skill_with_its_response_object_is_replied_to(): void
    {
        $this->playRecording('skill loaded');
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
