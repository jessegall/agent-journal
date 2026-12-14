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
use Illuminate\Contracts\Process\ProcessResult;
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

        foreach ($this->app->make(AccountProviderRegistry::class)->keys() as $key) {
            $this->assertTrue(isset($files["lib/programs/{$key}.sh"], $files["{$key}-context-usage.jq"]));
        }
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
        $server = "{$project}/.journal/stand-in";

        $result = $this->runInstalledJournal($home, []);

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

        $ran = explode("\n", trim(File::get("{$home}/program-ran")));

        $this->assertContains('sonnet', $ran);
        $this->assertContains("config={$home}/state/journal/stand-in/01kterminalchat", $ran);
        $this->assertContains("folder={$project}", $ran);
        $this->assertDirectoryDoesNotExist("{$server}/01kterminalchat");

        $token = Str::of(implode("\n", $ran))->match('/^token=(.+)$/m')->toString();

        $this->assertSame($report['fields']['token_digest'], hash('sha256', $token));
    }

    public function test_a_program_and_options_on_the_command_line_start_without_a_screen(): void
    {
        $home = sys_get_temp_dir().'/terminal-'.Str::random(8);

        $result = $this->runInstalledJournal($home, ['codex', '--model', 'gpt-6.1-terra']);

        $this->assertTrue($result->successful(), $result->errorOutput());

        $fields = File::json("{$home}/report.json")['fields'];

        $this->assertSame('codex', $fields['command']);
        $this->assertSame('gpt-6.1-terra', $fields['model']);
        $this->assertFileExists("{$home}/program-ran");
    }

    public function test_an_unknown_program_starts_nothing(): void
    {
        $home = sys_get_temp_dir().'/terminal-'.Str::random(8);

        $result = $this->runInstalledJournal($home, ['nothing']);

        $this->assertFalse($result->successful());
        $this->assertStringContainsString('nothing', $result->errorOutput());
        $this->assertFileDoesNotExist("{$home}/report.json");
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

    /**
     * Installs the client in the home and runs the journal command in a folder linked to a stand-in journal, with the
     * arguments and without a terminal.
     *
     * @param  string  $home
     * @param  list<string>  $arguments
     * @return ProcessResult
     */
    private function runInstalledJournal(string $home, array $arguments): ProcessResult
    {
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
        $program = "#!/bin/sh\nprintf '%s\\n' \"\$@\" \"config=\$CLAUDE_CONFIG_DIR\" \"folder=\$PWD\" \"token=\$JOURNAL_TOKEN\" > \"\$HOME/program-ran\"\n";

        foreach (['claude', 'codex'] as $command) {
            File::put("{$home}/bin/{$command}", $program);

            chmod("{$home}/bin/{$command}", 0755);
        }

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

        $result = Process::path($project)->env($environment)->run(['sh', '.journal/journal', ...$arguments]);

        $journal->stop();

        return $result;
    }
}
