<?php

declare(strict_types=1);

namespace Tests\Deprecated\Hooks;

use App\Deprecated\Drivers\Claude\ClaudeAdapter;
use App\Deprecated\Drivers\Hooks\Enums\HookEvent;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsHook;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\ProgramFixture;
use Tests\Deprecated\TestCase;

/**
 * A prompt Claude Code submits, played from its recorded payload, reaches the journal through the hook route, is replied to and is
 * recorded as one hook call of the agent.
 */
#[TestsHook(ClaudeAdapter::PROTOCOL, HookEvent::UserPromptSubmit)]
final class ClaudeAdapterUserPromptSubmitTest extends TestCase
{
    use CommitsHookRecords;
    use UsesTemporaryRootFolders;

    protected const array TABLES = ['agent_stacks', 'hook_calls', 'messages', 'activity_entries', 'skill_generations', 'skill_reads'];

    private const string ROUTE = 'hooks.reply';

    public function test_the_recorded_call_is_replied_to_and_recorded(): void
    {
        $this->useTemporaryFolderFor(RootFolder::SessionSkills);
        $this->journal->owner()->agent('Lead');
        $payload = ProgramFixture::load('ClaudeCode')->sentPayload('prompt');
        $target = route(self::ROUTE, ['driver' => ClaudeAdapter::PROTOCOL], false);

        $response = $this->journal->agentCall('Lead', 'POST', $target, $payload);

        $response->assertOk();
        $this->assertDatabaseCount('hook_calls', 1);
    }
}
