<?php

declare(strict_types=1);

namespace Tests\Hooks;

use App\Drivers\Codex\CodexAdapter;
use App\Drivers\Hooks\Enums\HookEvent;
use Tests\Support\CommitsHookRows;
use Tests\Support\Entries\Attributes\TestsHook;
use Tests\Support\ProgramFixture;
use Tests\TestCase;

/**
 * Codex's hook after a tool, played from its recorded payload, is replied to with the tool's response as the text the
 * tool printed.
 */
#[TestsHook(CodexAdapter::PROTOCOL, HookEvent::PostToolUse)]
final class CodexAdapterPostToolUseTest extends TestCase
{
    use CommitsHookRows;

    protected const array TABLES = ['agent_stacks', 'hook_calls'];

    private const string ROUTE = 'hooks.answer';

    public function test_a_finished_shell_command_with_its_printed_text_is_replied_to(): void
    {
        $this->journal->owner()->agent('Lead');
        $payload = ProgramFixture::load('Codex')->sentPayload('tool finished');
        $target = route(self::ROUTE, ['driver' => CodexAdapter::PROTOCOL], false);

        $response = $this->journal->agentCall('Lead', 'POST', $target, $payload);

        $response->assertOk()->assertJsonPath('exitCode', 0);
    }
}
