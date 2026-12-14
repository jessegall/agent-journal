<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Routes;

use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Engine\Testing\StandInServer;
use Domain\Terminals\Http\Controllers\ShowTerminalBundleController;
use Domain\Terminals\TerminalBundle;
use Domain\Terminals\Tests\Concerns\LinksFolders;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use PharData;

#[Tests(ShowTerminalBundleController::class)]
final class ShowTerminalBundleControllerTest extends EngineTestCase
{
    private const string SAMPLE_UNANSWERED_ORIGIN = 'http://127.0.0.1:9';

    private const string SAMPLE_COMMIT = '0123456789abcdef0123456789abcdef01234567';

    private const string SAMPLE_BEARER = 'Bearer ';

    use LinksFolders;

    public function test_the_archive_under_its_digest_holds_the_launcher_and_the_hook_relay(): void
    {
        $key = $this->servedFolderKey($this->actor());
        $digest = $this->app->make(TerminalBundle::class)->digest();

        $response = $this->withToken($key)->get("/terminal/bundle/{$digest}")->assertOk();

        $archive = $response->baseResponse->getFile()->getPathname();

        $this->assertSame($digest, hash_file('sha256', $archive));

        $files = new PharData($archive);

        $this->assertTrue(isset($files['launcher.sh'], $files['journal-hook.sh'], $files['lib/menu.sh']));
        $this->assertTrue(isset($files['codex-hooks.json'], $files['claude-context-usage.jq']));

        $programs = json_decode($files['drivers.json']->getContent(), true, flags: JSON_THROW_ON_ERROR);

        foreach ($this->app->make(AccountProviderRegistry::class)->all() as $index => $provider) {
            $key = $provider->key();

            $this->assertSame($key, $programs[$index]['command']);
            $this->assertSame($provider->modelKeys(), $programs[$index]['models']);
            $this->assertSame($provider->models()[0]->key(), $programs[$index]['defaultModel']);
            $this->assertSame($provider->efforts()[0]->key(), $programs[$index]['defaultEffort']);
            $this->assertTrue(isset($files["lib/programs/{$key}.sh"], $files["{$key}-context-usage.jq"]));
        }
    }

    public function test_the_project_tools_offer_sending_and_getting_files(): void
    {
        $key = $this->servedFolderKey($this->actor());
        $digest = $this->app->make(TerminalBundle::class)->digest();

        $response = $this->withToken($key)->get("/terminal/bundle/{$digest}")->assertOk();
        $files = new PharData($response->baseResponse->getFile()->getPathname());
        $menu = json_decode($files['menus/tools.json']->getContent(), true, flags: JSON_THROW_ON_ERROR);
        $tools = array_column($menu['components'][1]['items'], 'value');

        $this->assertSame(['send', 'get'], $tools);
        $this->assertFalse(isset($files['menus/clone.json'], $files['menus/worktree.json']));
        $this->assertFalse(isset($files['host/workspace-clone.sh']) || isset($files['host/workspace-worktree.sh']));
        $this->assertTrue(isset($files['commands/journal-send.md']));
        $this->assertFalse(isset($files['commands/journal-clone.md']) || isset($files['commands/journal-worktree.md']));
    }

    public function test_an_old_digest_is_not_found(): void
    {
        $key = $this->servedFolderKey($this->actor());

        $this->withExceptionHandling();

        $this->withToken($key)->get('/terminal/bundle/'.str_repeat('0', 64))->assertNotFound();
    }

    public function test_the_journal_command_runs_the_installed_client_registers_the_chat_and_starts_the_program(): void
    {
        $home = sys_get_temp_dir().'/terminal-'.Str::random(8);
        $project = "{$home}/project";
        $bundle = $this->app->make(TerminalBundle::class);
        $router = base_path('tests/Fixtures/Terminals/terminal-journal.php');

        $journal = StandInServer::start($router, [
            'BUNDLE_FILE' => $bundle->archivePath(),
            'REPORT_FILE' => "{$home}/report.json",
        ]);

        $server = "{$project}/.journal/stand-in";

        File::ensureDirectoryExists($server);

        File::put("{$server}/origin", $journal->address()."\n");
        File::put("{$server}/key", str_repeat('b', 64)."\n");

        File::copy(base_path('resources/host-scripts/journal-stub.sh'), "{$project}/.journal/journal");
        File::ensureDirectoryExists("{$home}/bin");
        File::put("{$home}/bin/claude", "#!/bin/sh\nprintf '%s\\n' \"\$@\" \"config=\$CLAUDE_CONFIG_DIR\" \"folder=\$PWD\" \"token=\$JOURNAL_TOKEN\" > \"\$HOME/claude-ran\"\n");

        chmod("{$home}/bin/claude", 0755);

        $path = "{$home}/bin:".getenv('PATH');

        $environment = [
            'HOME' => $home,
            'PATH' => $path,
            'XDG_STATE_HOME' => "{$home}/state",
            'XDG_DATA_HOME' => "{$home}/data",
        ];

        $installer = '. installer/lib/client.sh && install_client "$1" "$2" "$3" "$4"';

        Process::path(base_path())
            ->env($environment)
            ->run(['sh', '-c', $installer, 'install-client', base_path(), self::SAMPLE_COMMIT, 'file:///nowhere', 'version-6'])
            ->throw();

        $result = Process::path($project)->env($environment)->run(['sh', '.journal/journal']);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertDirectoryDoesNotExist("{$server}/bundles");

        $report = File::json("{$home}/report.json");

        $this->assertSame(self::SAMPLE_BEARER.str_repeat('b', 64), $report['authorization']);

        $this->assertSame([
            'claude',
            'sonnet',
            'medium',
        ], [
            $report['fields']['command'],
            $report['fields']['model'],
            $report['fields']['effort'],
        ]);

        $ran = explode("\n", trim(File::get("{$home}/claude-ran")));

        $this->assertContains('sonnet', $ran);
        $this->assertContains("config={$home}/state/journal/stand-in/01kterminalchat", $ran);
        $this->assertContains("folder={$project}", $ran);
        $this->assertDirectoryDoesNotExist("{$server}/01kterminalchat");

        $token = Str::of(implode("\n", $ran))->match('/^token=(.+)$/m')->toString();

        $this->assertSame($report['fields']['token_digest'], hash('sha256', $token));
    }

    public function test_typing_journal_in_a_program_never_reaches_the_journal_or_the_model(): void
    {
        $hook = base_path('app/Drivers/resources/journal-hook.sh');
        $prompt = json_encode(['prompt' => '/journal'], JSON_THROW_ON_ERROR);

        $withoutLauncher = Process::env(['JOURNAL_ORIGIN_FILE' => '/nowhere'])
            ->input($prompt)
            ->run(['sh', $hook, 'claude', 'UserPromptSubmit']);

        $withSwitchKey = Process::env(['JOURNAL_ORIGIN_FILE' => '/nowhere', 'JOURNAL_SWITCH_KEY' => 'F5'])
            ->input($prompt)
            ->run(['sh', $hook, 'claude', 'UserPromptSubmit']);

        $this->assertTrue($withoutLauncher->successful(), $withoutLauncher->errorOutput());
        $this->assertSame('block', json_decode($withoutLauncher->output(), true)['decision']);
        $this->assertStringContainsString('claude', json_decode($withoutLauncher->output(), true)['reason']);
        $this->assertStringContainsString('F5', json_decode($withSwitchKey->output(), true)['reason']);
    }

    public function test_the_journal_command_starts_nothing_while_the_journal_is_unreachable(): void
    {
        $home = sys_get_temp_dir().'/terminal-'.Str::random(8);
        $project = "{$home}/project";
        $server = "{$project}/.journal/stand-in";

        File::ensureDirectoryExists($server);

        File::put("{$server}/origin", self::SAMPLE_UNANSWERED_ORIGIN."\n");
        File::put("{$server}/key", str_repeat('b', 64)."\n");

        File::copy(base_path('resources/host-scripts/journal-stub.sh'), "{$project}/.journal/journal");
        File::ensureDirectoryExists("{$home}/bin");
        File::put("{$home}/bin/claude", "#!/bin/sh\ntouch \"\$HOME/claude-ran\"\n");

        chmod("{$home}/bin/claude", 0755);

        $path = "{$home}/bin:".getenv('PATH');

        $environment = [
            'HOME' => $home,
            'PATH' => $path,
            'XDG_STATE_HOME' => "{$home}/state",
            'XDG_DATA_HOME' => "{$home}/data",
        ];

        $installer = '. installer/lib/client.sh && install_client "$1" "$2" "$3" "$4"';

        Process::path(base_path())
            ->env($environment)
            ->run(['sh', '-c', $installer, 'install-client', base_path(), self::SAMPLE_COMMIT, 'file:///nowhere', 'version-6'])
            ->throw();

        $result = Process::path($project)->env($environment)->run(['sh', '.journal/journal']);

        $this->assertSame(1, $result->exitCode());
        $this->assertStringContainsString(self::SAMPLE_UNANSWERED_ORIGIN, $result->errorOutput());
        $this->assertFileDoesNotExist("{$home}/claude-ran");
    }
}
