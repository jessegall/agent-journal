<?php

declare(strict_types=1);

namespace Tests\Deprecated\Hooks;

use App\Agents\Inputs\ToolFinished;
use App\Deprecated\Drivers\Codex\CodexAdapter;
use App\Deprecated\Drivers\Codex\CodexDriver;
use App\Deprecated\Drivers\Hooks\Enums\HookEvent;
use App\Deprecated\Drivers\Hooks\Enums\ToolOutcome;
use App\Deprecated\Drivers\Hooks\GuardedCall;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Inputs\Data\HookIdentity;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\TestsHook;
use Tests\Deprecated\Support\Files\UsesTemporaryRootFolders;
use Tests\Deprecated\Support\ProgramFixture;
use Tests\Deprecated\Support\Skills\NewestSessionViewsScope;
use Tests\Deprecated\Support\TestId;
use Tests\Deprecated\TestCase;

/**
 * Codex's hook after a tool, played from its recorded payload, is replied to with the tool's response as the text the
 * tool printed; a shell line that printed a handed skill's SKILL.md whole records that skill as read.
 */
#[TestsHook(CodexAdapter::PROTOCOL, HookEvent::PostToolUse)]
final class CodexAdapterPostToolUseTest extends TestCase
{
    use CommitsHookRecords;
    use UsesTemporaryRootFolders;

    protected const array TABLES = ['agent_stacks', 'hook_calls', 'skill_generations', 'skill_reads'];

    private const string ROUTE = 'hooks.reply';

    public function test_a_finished_shell_command_with_its_printed_text_is_replied_to(): void
    {
        $this->journal->owner()->agent('Lead');
        $payload = ProgramFixture::load('Codex')->sentPayload('tool finished');
        $target = route(self::ROUTE, ['driver' => CodexAdapter::PROTOCOL], false);

        $response = $this->journal->agentCall('Lead', 'POST', $target, $payload);

        $response->assertOk()->assertJsonPath('exitCode', 0);
    }

    public function test_recorded_stdout_without_an_exit_code_has_an_unknown_outcome(): void
    {
        $payload = ProgramFixture::load('Codex')->payload('tool finished');
        $hook = new HookIdentity(TestId::of(1), TestId::of(2), 'hook', 'digest');

        $call = $this->journal->service(CodexAdapter::class)->callFor($payload, $hook);

        $this->assertInstanceOf(GuardedCall::class, $call);
        $this->assertInstanceOf(ToolFinished::class, $call->input);
        $this->assertSame(ToolOutcome::Unknown, $call->input->finishedTool->outcome);
    }

    public function test_a_shell_line_that_printed_a_handed_skill_whole_records_it_as_read(): void
    {
        $this->useTemporaryFolderFor(RootFolder::SessionSkills);
        $this->journal->owner()->agent('Lead')->refreshSkills();
        $session = $this->journal->sessionCalled('Lead');
        $folder = $this->journal->handSkillsTo($session);
        $payload = ProgramFixture::load('Codex')->sentPayload('tool finished');
        $payload['tool_input']['command'] = 'cat '.CodexDriver::SKILLS_FOLDER.'/journal/SKILL.md';
        $payload['tool_response'] = $this->app->make(FileService::class)->read($folder->child('journal/SKILL.md'));
        $target = route(self::ROUTE, ['driver' => CodexAdapter::PROTOCOL], false);

        $this->journal->agentCall('Lead', 'POST', $target, $payload)->assertOk();

        $sessionReads = new NewestSessionViewsScope($session->id, 5);
        $reads = array_values($session->skillReadEntries()->tap($sessionReads)->get()->all());
        $this->assertSame(['journal'], array_column($reads, 'skill_key'));
    }
}
