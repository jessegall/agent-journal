<?php

declare(strict_types=1);

namespace Tests\Hooks;

use App\Drivers\Codex\CodexAdapter;
use App\Drivers\Hooks\Dtos\HookPayload;
use App\Drivers\Hooks\Enums\HookEvent;
use App\Drivers\Hooks\JournalToolCall;
use App\Mcp\Servers\BoostDocumentationServer;
use App\Support\Files\Enums\RootFolder;
use App\Support\Inputs\Data\HookIdentity;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsHook;
use Tests\Support\Files\UsesTemporaryRootFolders;
use Tests\Support\ProgramFixture;
use Tests\Support\TestIds;
use Tests\TestCase;

/**
 * A shell command Codex is about to run, played from its recorded payload, reaches the journal through the hook route, is replied to and is
 * recorded as one hook call of the agent.
 */
#[TestsHook(CodexAdapter::PROTOCOL, HookEvent::PreToolUse)]
final class CodexAdapterPreToolUseTest extends TestCase
{
    use CommitsHookRecords;
    use UsesTemporaryRootFolders;

    protected const array TABLES = ['agent_stacks', 'hook_calls', 'messages', 'activity_entries', 'skill_generations', 'skill_reads'];

    private const string ROUTE = 'hooks.reply';

    public function test_boost_documentation_search_reaches_the_boost_documentation_server(): void
    {
        $payload = ProgramFixture::load('Codex')->sentPayload('shell command');
        $payload['tool_name'] = BoostDocumentationServer::TOOL_CALL;
        $payload['tool_input'] = ['queries' => ['deferred props']];
        $input = HookPayload::from($payload);
        $hook = new HookIdentity(TestIds::of(1), TestIds::of(2), 'hook', 'digest');

        $call = $this->journal->service(CodexAdapter::class)->callFor($input, $hook);

        $this->assertInstanceOf(JournalToolCall::class, $call);
        $this->assertFalse($call->walksStack());
    }

    public function test_the_recorded_call_is_replied_to_and_recorded(): void
    {
        $this->useTemporaryFolderFor(RootFolder::SessionSkills);
        $this->journal->owner()->agent('Lead');
        $payload = ProgramFixture::load('Codex')->sentPayload('shell command');
        $target = route(self::ROUTE, ['driver' => CodexAdapter::PROTOCOL], false);

        $response = $this->journal->agentCall('Lead', 'POST', $target, $payload);

        $response->assertOk();
        $this->assertDatabaseCount('hook_calls', 1);
    }
}
