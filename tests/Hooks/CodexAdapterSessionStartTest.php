<?php

declare(strict_types=1);

namespace Tests\Hooks;

use App\Drivers\Codex\CodexAdapter;
use App\Drivers\Codex\CodexDriver;
use App\Drivers\Dtos\DriverContext;
use App\Drivers\Hooks\Enums\HookEvent;
use App\Support\Files\Enums\RootFolder;
use Tests\Support\CommitsHookRecords;
use Tests\Support\Entries\Attributes\TestsHook;
use Tests\Support\Files\UsesTemporaryRootFolders;
use Tests\Support\ProgramFixture;
use Tests\TestCase;

/**
 * Codex's session start, played from its recorded payload, reaches the journal through the hook route, is replied to and is
 * recorded as one hook call of the agent.
 */
#[TestsHook(CodexAdapter::PROTOCOL, HookEvent::SessionStart)]
final class CodexAdapterSessionStartTest extends TestCase
{
    use CommitsHookRecords;
    use UsesTemporaryRootFolders;

    protected const array TABLES = ['agent_stacks', 'hook_calls', 'messages', 'activity_entries', 'skill_generations', 'skill_reads'];

    private const string ROUTE = 'hooks.reply';

    public function test_the_driver_starts_a_subagent_with_the_boost_server(): void
    {
        $driver = $this->app->make(CodexDriver::class);
        $context = new DriverContext('session', 'generation', 'thread', false, 'gpt-6.2-sol', 'medium');

        $command = $driver->protocolCommand($context);

        $this->assertContains('mcp_servers.laravel-boost.url="http://journal:54700/agent/mcp/boost"', $command);
        $this->assertContains('mcp_servers.laravel-boost.bearer_token_env_var="JOURNAL_TOKEN"', $command);
    }

    public function test_the_recorded_call_is_replied_to_and_recorded(): void
    {
        $this->useTemporaryFolderFor(RootFolder::SessionSkills);
        $this->journal->owner()->agent('Lead');
        $payload = ProgramFixture::load('Codex')->sentPayload('session start');
        $target = route(self::ROUTE, ['driver' => CodexAdapter::PROTOCOL], false);

        $response = $this->journal->agentCall('Lead', 'POST', $target, $payload);

        $response->assertOk();
        $this->assertDatabaseCount('hook_calls', 1);
    }
}
