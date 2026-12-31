<?php

declare(strict_types=1);

namespace Tests\Drivers\Codex;

use App\Drivers\Codex\CodexAccountProvider;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(CodexAccountProvider::class)]
final class CodexAccountProviderTest extends EngineTestCase
{
    private const string ADDRESS = 'https://auth.openai.com/codex/device';

    private const string CODE = 'FAKE-CODE1';

    public function test_the_address_and_the_code_are_found_in_a_coloured_prompt(): void
    {
        $challenge = new CodexAccountProvider()->signIn()->challengeIn("\e[94m".self::ADDRESS."\e[0m\n\n\e[94m".self::CODE."\e[0m\n");

        $this->assertSame(self::ADDRESS, $challenge->get()->url);
        $this->assertSame(self::CODE, $challenge->get()->code->get());
    }

    public function test_an_address_without_its_code_gives_no_challenge(): void
    {
        $this->assertTrue(new CodexAccountProvider()->signIn()->challengeIn(self::ADDRESS)->isEmpty());
    }

    public function test_it_names_the_instruction_files_its_driver_reads(): void
    {
        $files = new CodexAccountProvider()->files()->instructionFiles();

        $this->assertSame(['AGENTS.override.md', 'AGENTS.md'], $files->files);
        $this->assertFalse($files->readsEveryFile);
        $this->assertSame(0, $files->importDepth);
    }

    public function test_its_driver_is_set_to_read_as_much_as_it_says(): void
    {
        $setting = 'project_doc_max_bytes = '.new CodexAccountProvider()->files()->instructionFiles()->maxBytes->get();

        $this->assertStringContainsString($setting, File::get(app_path('Drivers/Codex/resources/config.toml')));
        $this->assertStringContainsString($setting, File::get(resource_path('terminal-drivers/codex/codex-config.toml')));
    }

    public function test_it_names_its_own_flag_that_skips_permission_questions(): void
    {
        $this->assertSame('--dangerously-bypass-approvals-and-sandbox', new CodexAccountProvider()->skipPermissionsFlag()->get());
        $this->assertSame('--dangerously-bypass-approvals-and-sandbox', new CodexAccountProvider()->skipFlagWhen(true)->get());
        $this->assertTrue(new CodexAccountProvider()->skipFlagWhen(false)->isEmpty());
    }

    public function test_it_names_its_own_flag_that_keeps_an_agent_from_the_web(): void
    {
        $this->assertSame('--config=web_search="disabled"', new CodexAccountProvider()->webFlagWhen(false)->get());
        $this->assertTrue(new CodexAccountProvider()->webFlagWhen(true)->isEmpty());
    }

    public function test_the_hook_at_the_end_of_a_session_takes_no_longer_than_codex_lets_it(): void
    {
        $hooks = json_decode(File::get(app_path('Drivers/Codex/resources/hooks.json')), true);

        $this->assertSame(3, data_get($hooks, 'hooks.SessionEnd.0.hooks.0.timeout'));
    }

    public function test_a_question_for_permission_is_marked_for_the_display_of_its_terminal(): void
    {
        $hooks = json_decode(File::get(app_path('Drivers/Codex/resources/hooks.json')), true);
        $folder = sys_get_temp_dir().'/codex-asks-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        Process::env(['JOURNAL_DISPLAY_FOLDER' => $folder])
            ->input('{"tool_name":"Bash"}')
            ->run(['sh', '-c', data_get($hooks, 'hooks.PermissionRequest.0.hooks.1.command')])
            ->throw();

        $this->assertSame("Bash\n", File::get("{$folder}/asks"));

        File::deleteDirectory($folder);
    }

    public function test_codex_names_every_hook_that_does_not_run_with_each_request_to_its_model(): void
    {
        $hooks = json_decode(File::get(app_path('Drivers/Codex/resources/hooks.json')), true)['hooks'];

        $this->assertEqualsCanonicalizing([
            'SessionStart', 'UserPromptSubmit', 'PreToolUse', 'PermissionRequest', 'PostToolUse', 'PreCompact',
            'PostCompact', 'SubagentStart', 'SubagentStop', 'Stop', 'Interrupt', 'SessionEnd',
        ], array_keys($hooks));
    }
}
