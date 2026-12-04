<?php

declare(strict_types=1);

namespace Tests\Wire\Installation;

use App\Drivers\Claude\ClaudeDriver;
use App\Drivers\Claude\ClaudeTokenSignIn;
use App\Projects\Commands\CancelProjectExportAttempt\CancelProjectExportAttemptCommand;
use App\Projects\Commands\ConfirmProjectExportAttempt\ConfirmProjectExportAttemptCommand;
use App\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Support\Handover\OneTimeCode;
use Closure;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Tests\Support\Entries\Attributes\OverTheWire;
use Tests\Support\Installation\MockDocker;
use Tests\Support\CommitsHookRows;
use Tests\TestCase;

#[OverTheWire]
final class FolderReportScriptTest extends TestCase
{
    use CommitsHookRows;

    /**
     * A terminal registration reads one snapshot, so the scenarios commit and the test empties these after.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts', 'agent_stops'];

    private const string STATUS = 'connections.projects.folder-report-status';

    /**
     * The folder key the journal's recorded replies were made with; the script's own key is made on the host.
     */
    /**
     * The registration the journal's recorded reply was made for; the launcher sends its own.
     */
    private const array REGISTRATION = [
        'command' => 'claude',
        'name' => 'Recorded chat',
        'terminal' => 'tty-recorded',
        'token_digest' => '2222222222222222222222222222222222222222222222222222222222222222',
        'model' => 'sonnet',
        'effort' => 'medium',
    ];

    private const string HOST_KEY = 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb';

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/journal-folder-report-'.bin2hex(random_bytes(6));
        File::makeDirectory($this->folder);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_the_terminal_waits_then_shows_the_confirmed_folder(): void
    {
        $terminal = $this->terminalAfter(
            fn (string $attempt) => $this->journal->asOwner(new ConfirmProjectExportAttemptCommand($attempt)),
        );

        $this->assertSame(0, $terminal->getExitCode(), $terminal->getErrorOutput());
        $this->assertStringContainsString('confirmed', $terminal->getErrorOutput());
    }

    public function test_the_terminal_waits_then_reports_the_refused_folder(): void
    {
        $terminal = $this->terminalAfter(
            fn (string $attempt) => $this->journal->asOwner(new CancelProjectExportAttemptCommand($attempt)),
        );

        $this->assertSame(1, $terminal->getExitCode(), $terminal->getErrorOutput());
        $this->assertStringContainsString('cancelled', $terminal->getErrorOutput());
    }

    public function test_a_folder_on_another_machine_keeps_the_key_it_made_once_confirmed(): void
    {
        $this->markAnotherMachine();

        $terminal = $this->terminalAfter(
            fn (string $attempt) => $this->journal->asOwner(new ConfirmProjectExportAttemptCommand($attempt)),
        );

        $link = $this->linkFolder();
        $this->assertSame(0, $terminal->getExitCode(), $terminal->getErrorOutput());
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', File::get("{$link}/key"));
        $this->assertFileDoesNotExist("{$link}/.key.pending");
        $this->assertStringNotContainsString(File::get("{$link}/key"), File::get("{$this->folder}/requests.log"));
    }

    public function test_a_linked_folder_starts_claude_with_its_terminal_files_and_local_login(): void
    {
        $login = $this->fakeLogin('local-file');
        $this->writeLocalLogin($login);
        $config = $this->startLinkedClaude('Linux');

        $this->assertClaudeLogin($config, $login, 'local-file');
        $state = File::json("{$config}/.claude.json");
        $workspace = (string) realpath($this->folder);
        $this->assertTrue($state['hasCompletedOnboarding']);
        $this->assertSame([$workspace], array_keys($state['projects']));
        $this->assertTrue($state['projects'][$workspace]['hasTrustDialogAccepted']);
        $this->assertTrue($state['projects'][$workspace]['hasCompletedProjectOnboarding']);
    }

    public function test_a_mac_starts_claude_with_the_default_keychain_login(): void
    {
        $login = $this->fakeLogin('local-keychain');
        File::put("{$this->folder}/keychain-login", $login);
        $this->writeLocalLogin($this->fakeLogin('file-fallback'));

        $config = $this->startLinkedClaude('Darwin');

        $this->assertClaudeLogin($config, $login, 'local-keychain');
    }

    private function fakeLogin(string $token): string
    {
        $signIn = new ClaudeTokenSignIn;

        return $signIn->loginFilesOf($token)[ClaudeDriver::CREDENTIALS_FILE];
    }

    private function writeLocalLogin(string $login): void
    {
        $folder = "{$this->folder}/home/.claude";
        File::ensureDirectoryExists($folder, 0700, true);
        File::put($folder.'/'.ClaudeDriver::CREDENTIALS_FILE, $login);
    }

    private function assertClaudeLogin(string $config, string $login, string $token): void
    {
        $credentials = $config.'/'.ClaudeDriver::CREDENTIALS_FILE;
        $this->assertSame($login, File::get($credentials));
        $this->assertSame(0600, fileperms($credentials) & 0777);
        $this->assertSame(0700, fileperms($config) & 0777);
        $this->assertStringNotContainsString($token, File::get("{$this->folder}/requests.log"));
        $this->assertStringNotContainsString($token, File::get("{$this->folder}/claude-start"));
    }

    private function startLinkedClaude(string $platform): string
    {
        $this->markAnotherMachine();
        $this->terminalAfter(
            fn (string $attempt) => $this->journal->asOwner(new ConfirmProjectExportAttemptCommand($attempt)),
        );
        $this->journal->installProfiles();
        $headers = ['Authorization' => 'Bearer '.self::HOST_KEY];
        $version = $this->get(route('terminal.bundle'), $headers)->assertOk();
        $bundle = $this->get(route('terminal.bundle-content', ['digest' => $version->json('digest')]), $headers);
        File::put("{$this->folder}/bundle-version", (string) $version->getContent());
        File::put("{$this->folder}/bundle.tar", (string) $bundle->assertOk()->getContent());
        $registration = $this->postJson(route('terminal.sessions'), self::REGISTRATION, $headers)->assertOk();
        File::put("{$this->folder}/terminal-session", (string) $registration->getContent());

        File::put("{$this->folder}/platform", $platform);
        $home = "{$this->folder}/home";
        $environment = [...new MockDocker($this->folder)->environment(), 'HOME' => $home];
        $journal = new Process(['sh', "{$home}/.agent-journal/stub/journal", 'claude'], $this->folder, $environment, null, 10);
        $journal->run();

        $this->assertSame(0, $journal->getExitCode(), $journal->getErrorOutput());
        $start = $this->claudeStart();
        $config = $start['config'];
        $this->assertStringStartsWith("{$home}/.agent-journal/journals/", $config);
        $arguments = explode(' ', $start['arguments']);
        $this->assertSame("{$config}/journal-mcp.json", $arguments[array_search('--mcp-config', $arguments, true) + 1]);
        $this->assertStringContainsString('/journal-hook.sh', File::get("{$config}/settings.json"));
        $this->assertStringContainsString("token_digest={$start['token']}", File::get("{$this->folder}/requests.log"));
        $installed = "{$home}/.agent-journal/bundles/{$version->json('digest')}";
        $this->assertFileExists("{$installed}/launcher.sh");
        $this->assertFileExists("{$installed}/lib/menu.sh");
        $this->assertFileExists("{$installed}/menus/new-chat.json");
        $this->assertDirectoryDoesNotExist("{$home}/.agent-journal/bundles/.lock.{$version->json('digest')}");
        $this->assertStringContainsString('.agent-journal/stub/journal', File::get("{$home}/.zshrc"));

        return $config;
    }

    /**
     * What the Claude Code mock was started with: its arguments, its config folder, its origin file and its token's
     * digest.
     *
     * @return array<string, string>
     */
    private function claudeStart(): array
    {
        $lines = File::lines("{$this->folder}/claude-start")->filter()->values()->all();
        $pairs = array_map(fn (string $line) => explode(' ', $line, 2), $lines);

        return array_column($pairs, 1, 0);
    }

    public function test_a_refused_folder_on_another_machine_drops_its_key(): void
    {
        $this->markAnotherMachine();

        $this->terminalAfter(
            fn (string $attempt) => $this->journal->asOwner(new CancelProjectExportAttemptCommand($attempt)),
        );

        $this->assertFileDoesNotExist("{$this->linkFolder()}/key");
        $this->assertFileDoesNotExist("{$this->linkFolder()}/.key.pending");
    }

    /**
     * The journal's machine mark names a root this test's machine lacks, so the script reports another machine.
     */
    private function markAnotherMachine(): void
    {
        $id = "storage/framework/testing/machine-{$this->name()}";
        $root = "storage/framework/testing/root-{$this->name()}";
        File::put(base_path($id), str_repeat('a', 32));
        File::put(base_path($root), '/nowhere/installation');
        config(['project-exports.machine_id' => $id, 'project-exports.installation_root' => $root]);
        $this->beforeApplicationDestroyed(fn () => File::delete([base_path($id), base_path($root)]));
    }

    private function linkFolder(): string
    {
        $origin = rtrim(url('/'), '/');
        $journal = "{$this->folder}/home/.agent-journal/journals/".hash('sha256', $origin);

        return "{$journal}/folders/".hash('sha256', (string) realpath($this->folder));
    }

    /** @param Closure(string): mixed $decide */
    private function terminalAfter(Closure $decide): Process
    {
        $codes = $this->app->make(OneTimeCode::class);
        $code = $codes->make();
        $digest = $codes->digestOf($code);
        $attempt = $this->journal->owner()->asOwner(new IssueProjectExportAttemptCommand($digest, null));
        $script = $this->get(route('connections.projects.folder-script', ['code' => $code]))->assertOk();
        $headers = ['Authorization' => "Bearer {$code}"];

        $reported = $this->postJson(route('connections.projects.folder-reports'), [
            'path' => $this->folder,
            'machine' => 'folder-reporter',
            'folder_key' => self::HOST_KEY,
        ], $headers)->assertOk();
        $waiting = $this->get(route(self::STATUS), $headers)->assertOk();
        $decide($attempt);
        $decision = $this->get(route(self::STATUS), $headers)->assertOk();

        File::put("{$this->folder}/folder-report", (string) $reported->getContent());
        File::put("{$this->folder}/folder-waiting", (string) $waiting->getContent());
        File::put("{$this->folder}/folder-decision", (string) $decision->getContent());

        $docker = new MockDocker($this->folder);
        $environment = [...$docker->environment(), 'HOME' => "{$this->folder}/home"];
        $terminal = new Process(['sh'], $this->folder, $environment, (string) $script->getContent(), 5);
        $terminal->run();
        $log = File::get("{$this->folder}/requests.log");

        $this->assertSame(2, substr_count($log, '/connections/projects/folder-report-status'));
        $this->assertStringContainsString(route('connections.projects'), $terminal->getErrorOutput());
        $this->assertStringNotContainsString($code, $terminal->getOutput().$terminal->getErrorOutput().$log);

        return $terminal;
    }
}
