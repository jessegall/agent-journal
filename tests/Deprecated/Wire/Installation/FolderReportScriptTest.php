<?php

declare(strict_types=1);

namespace Tests\Deprecated\Wire\Installation;

use App\Deprecated\Access\Dtos\OwnerAuthority;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActorSetter;
use App\Deprecated\Drivers\Claude\ClaudeDriver;
use App\Deprecated\Drivers\Claude\ClaudeTokenSignIn;
use App\Deprecated\Drivers\Codex\CodexKeySignIn;
use App\Deprecated\Http\Agents\TerminalWake;
use App\Deprecated\Http\Handover\OneTimeCode;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use App\Deprecated\Projects\Commands\CancelProjectExportAttempt\CancelProjectExportAttemptCommand;
use App\Deprecated\Projects\Commands\ConfirmProjectExportAttempt\ConfirmProjectExportAttemptCommand;
use App\Deprecated\Projects\Commands\IssueProjectExportAttempt\IssueProjectExportAttemptCommand;
use App\Deprecated\Projects\Data\ConfirmedProjectExport;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Models\SessionToken;
use App\Deprecated\Skills\Commands\RefreshSkills\RefreshSkillsCommand;
use Closure;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Process\Process;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\CommitsHookRecords;
use Tests\Deprecated\Support\Entries\Attributes\OverTheWire;
use Tests\Deprecated\Support\Installation\MockDocker;
use Tests\Deprecated\TestCase;

#[OverTheWire]
final class FolderReportScriptTest extends TestCase
{
    private const string NOT_LINKED = 'not linked';

    private const string JOURNAL_SKILL_TEXT = '# Journal';

    private const string TOKEN_SETTING = 'bearer_token_env_var = "JOURNAL_TOKEN"';

    private const string IMPLICIT_INVOCATION_OFF = 'allow_implicit_invocation: false';

    private const string BUILD_REQUEST = 'Send me the build output.';

    private const string SECOND_BUILD_REQUEST = 'Send me the second build output.';

    private const string SENT_DURING_WAIT = 'Sent during the wait.';

    use CommitsHookRecords;

    /**
     * A terminal registration reads one snapshot, so the scenarios commit and the test empties these after.
     */
    private const array TABLES = ['agent_stacks', 'shell_receipts', 'agent_stops'];

    private const string STATUS = 'connections.projects.folder-report-status';

    private const string WAKE_ROUTE = 'hooks.journal.terminal-wake';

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
        $this->journal->owner();

        $this->folder = sys_get_temp_dir().'/journal folder & report-'.bin2hex(random_bytes(6));
        File::makeDirectory($this->folder);
        File::ensureDirectoryExists("{$this->folder}/home/.local/bin", 0700, true);
        $git = new Process(['git', 'init', '-q'], $this->folder);
        $git->mustRun();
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

    public function test_a_link_command_the_journal_no_longer_knows_says_so_on_the_card(): void
    {
        $codes = $this->app->make(OneTimeCode::class);
        $code = $codes->make();
        $this->journal->asOwner(new IssueProjectExportAttemptCommand($codes->digestOf($code)));
        $script = $this->get(route('connections.projects.folder-script', ['code' => $code]))->assertOk();
        $unknown = $codes->make();
        $refused = $this->postJson(route('connections.projects.folder-reports'), [
            'path' => $this->folder,
            'machine' => 'folder-reporter',
            'folder_key' => self::HOST_KEY,
        ], ['Authorization' => "Bearer {$unknown}"]);
        File::put("{$this->folder}/folder-report", (string) $refused->getContent());
        File::put("{$this->folder}/folder-report-code", (string) $refused->getStatusCode());

        $terminal = new Process(['sh'], $this->folder, $this->environment(), (string) $script->getContent(), 5);
        $terminal->run();

        $this->assertSame(1, $terminal->getExitCode(), $terminal->getErrorOutput());
        $this->assertStringContainsString('expired', $terminal->getErrorOutput());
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
        $this->assertSame(0600, fileperms("{$link}/key") & 0777);
        $this->assertSame(0600, fileperms("{$link}/origin") & 0777);
        $this->assertSame([], glob("{$link}/.key.pending.*"));
        $this->assertFileExists("{$this->folder}/.journal/journal");
        $this->assertTrue(is_executable($this->launcherPath()));
        $this->assertContains('/.journal/', File::lines("{$this->folder}/.git/info/exclude")->all());
        $this->assertFileDoesNotExist("{$this->folder}/home/.zshrc");
        $this->assertFileDoesNotExist("{$this->folder}/home/.bashrc");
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
        $this->assertSame([$config, $workspace], array_keys($state['projects']));
        $this->assertTrue($state['projects'][$workspace]['hasTrustDialogAccepted']);
        $this->assertTrue($state['projects'][$workspace]['hasCompletedProjectOnboarding']);
        $this->assertProjectCommands($config.'/commands');
        $hooks = File::json("{$config}/settings.json")['hooks'];

        foreach (['SessionStart', 'Stop'] as $moment) {
            $wake = $hooks[$moment][0]['hooks'][1];
            $this->assertTrue($wake['asyncRewake']);
            $this->assertStringContainsString('wait-for-work.sh', $wake['command']);
        }
    }

    public function test_a_mac_starts_claude_with_the_default_keychain_login(): void
    {
        $login = $this->fakeLogin('local-keychain');
        File::put("{$this->folder}/keychain-login", $login);
        $this->writeLocalLogin($this->fakeLogin('file-fallback'));

        $config = $this->startLinkedClaude('Darwin');

        $this->assertClaudeLogin($config, $login, 'local-keychain');
    }

    public function test_relinking_moves_home_links_and_keeps_the_existing_project(): void
    {
        $this->markAnotherMachine();
        $folder = $this->journal->linkedFolder($this->folder, 'folder-reporter', self::HOST_KEY);
        $origin = rtrim(url('/'), '/');
        $other = 'https://other.example.test';
        $first = $this->homeLink($origin);
        $second = $this->homeLink($other);
        $version = $this->get(route('terminal.bundle'), ['Authorization' => 'Bearer '.self::HOST_KEY])->assertOk();
        File::put("{$this->folder}/bundle-version", (string) $version->getContent());
        $digest = $version->json('digest');
        $uri = route('terminal.bundle-content', ['digest' => $digest]);
        $bundle = $this->get($uri, [
            'Authorization' => 'Bearer '.self::HOST_KEY,
        ])->assertOk();
        File::put("{$this->folder}/bundle.tar", (string) $bundle->getContent());
        $profile = "{$this->folder}/home/.zshrc";
        $previousProfile = "# existing settings\n";
        File::put($profile, $previousProfile);

        $terminal = $this->terminalAfter(function (string $attempt) use ($folder): void {
            $linked = $this->journal->asOwner(new ConfirmProjectExportAttemptCommand($attempt))->get();
            $this->assertEquals(ConfirmedProjectExport::linked($folder->project_id), $linked);
        });

        $this->assertSame(0, $terminal->getExitCode(), $terminal->getErrorOutput());
        $this->assertSame(self::HOST_KEY, File::get($this->linkFolder().'/key'));
        $this->assertSame(self::HOST_KEY, File::get("{$this->folder}/.journal/other.example.test/key"));
        $this->assertSame($previousProfile, File::get($profile));
        $this->assertFileDoesNotExist("{$first}/key");
        $this->assertFileDoesNotExist("{$second}/key");

        $choose = new Process([$this->launcherPath(), 'claude'], $this->folder, $this->environment(), null, 5);
        $choose->run();
        $this->assertSame(1, $choose->getExitCode());
        $this->assertStringContainsString('other.example.test', $choose->getErrorOutput());

        $selected = new Process(
            [$this->launcherPath(), '--server', 'other.example.test', 'unsupported'],
            $this->folder,
            $this->environment(),
            null,
            5,
        );
        $selected->run();
        $this->assertSame(2, $selected->getExitCode(), $selected->getErrorOutput());
        $requests = File::get("{$this->folder}/requests.log");
        $this->assertStringContainsString($other.'/terminal/bundle', $requests);
        $this->assertStringNotContainsString(self::HOST_KEY, $requests);
    }

    public function test_the_path_launcher_refuses_folders_outside_the_link(): void
    {
        $this->markAnotherMachine();
        $this->terminalAfter(
            fn (string $attempt) => $this->journal->asOwner(new ConfirmProjectExportAttemptCommand($attempt)),
        );
        $outside = new Process([$this->launcherPath()], dirname($this->folder), $this->environment(), null, 5);
        $outside->run();

        $this->assertSame(1, $outside->getExitCode());
        $this->assertStringContainsString(self::NOT_LINKED, $outside->getErrorOutput());
    }

    public function test_the_skill_layout_links_codex_project_skills_and_keeps_journal_skills_private(): void
    {
        $projectSkill = "{$this->folder}/.agents/skills/codex-review";
        $claudeSkill = "{$this->folder}/.claude/skills/claude-review";
        $target = "{$this->folder}/.journal/journal.test/chat/skills";

        foreach ([$projectSkill, $claudeSkill] as $entry) {
            File::ensureDirectoryExists($entry, 0700, true);
            File::put("{$entry}/SKILL.md", "# Review\n");
        }

        $library = base_path('resources/terminal/lib/skills.sh');
        $reply = json_encode(['skills' => ['journal/SKILL.md' => self::JOURNAL_SKILL_TEXT]], JSON_THROW_ON_ERROR);
        $write = new Process(
            [
                'sh',
                '-c',
                '. "$1"; write_chat_skills "$2" "$3" "$4"',
                'skills',
                $library,
                $target,
                $this->folder.'/.agents/skills',
                $reply,
            ],
            $this->folder,
            $this->environment(),
        );
        $write->mustRun();

        $this->assertSame($projectSkill, readlink("{$target}/codex-review"));
        $this->assertFileDoesNotExist("{$target}/claude-review/SKILL.md");
        $this->assertSame(self::JOURNAL_SKILL_TEXT, trim(File::get("{$target}/journal/SKILL.md")));
    }

    private function homeLink(string $origin): string
    {
        $journal = "{$this->folder}/home/.agent-journal/journals/".hash('sha256', $origin);
        $folder = $journal.'/folders/'.hash('sha256', (string) realpath($this->folder));
        File::ensureDirectoryExists($folder, 0700, true);
        File::put("{$journal}/origin", $origin."\n");
        File::put("{$folder}/key", self::HOST_KEY);

        return $folder;
    }

    public function test_a_linked_folder_starts_codex_in_its_home_and_relays_a_recorded_hook(): void
    {
        $this->markAnotherMachine();
        $this->terminalAfter(
            fn (string $attempt) => $this->journal->asOwner(new ConfirmProjectExportAttemptCommand($attempt)),
        );
        $this->journal->installProfiles();
        $this->journal->asSystem(new RefreshSkillsCommand(), 'skill refresh');
        $projectSkill = "{$this->folder}/.agents/skills/codex-review";
        File::ensureDirectoryExists($projectSkill, 0700, true);
        File::put("{$projectSkill}/SKILL.md", "# Review\n");
        File::ensureDirectoryExists("{$this->folder}/.codex");
        File::put(
            "{$this->folder}/.codex/hooks.json",
            '{"hooks":{"SessionStart":[{"hooks":[{"command":"project-hook"}]}]}}',
        );
        $login = new CodexKeySignIn()->loginFilesOf('codex-local-fixture');
        $home = "{$this->folder}/issuer";
        File::ensureDirectoryExists($home);
        File::put("{$home}/auth.json", $login['auth.json']);

        $token = 'registered-codex-test-session';
        $request = [
            ...self::REGISTRATION,
            'command' => 'codex',
            'model' => 'gpt-6.2-sol',
            'effort' => 'high',
            'token_digest' => SessionToken::digestOf($token),
        ];
        $registration = $this->recordTerminal($request);
        $recording = File::json(base_path('domain/Scripts/resources/recordings/codex.json'));
        $hook = $recording['session start'];
        $response = $this->postJson(route('hooks.reply', ['driver' => 'codex']), $hook, [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk();
        File::put("{$this->folder}/codex-start-hook", json_encode($hook, JSON_THROW_ON_ERROR));
        File::put("{$this->folder}/hook-reply", (string) $response->getContent());
        File::put("{$this->folder}/hook-status", (string) $response->getStatusCode());

        $environment = [...$this->environment(), 'CODEX_HOME' => $home];
        $start = new Process(
            [$this->launcherPath(), 'codex', '--effort', 'high'],
            $this->folder,
            $environment,
            null,
            10,
        );
        $start->mustRun();

        $config = $this->linkFolder().'/'.$registration['session'];
        $started = $this->programStart('codex');
        $arguments = json_decode($started['arguments'], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame($config, $started['config']);
        $this->assertSame($config, $started['directory']);
        $this->assertContains('model_reasoning_effort="high"', $arguments);
        $this->assertContains('gpt-6.2-sol', $arguments);
        $this->assertNotContains('--effort', $arguments);
        $this->assertFileExists("{$config}/.journal-chat");
        $this->assertStringContainsString(self::TOKEN_SETTING, File::get("{$config}/config.toml"));
        $this->assertStringNotContainsString('project-hook', File::get("{$config}/hooks.json"));
        $this->assertSame($projectSkill, readlink("{$config}/.agents/skills/codex-review"));
        $actual = File::get("{$config}/.agents/skills/journal/SKILL.md");
        $this->assertSame(
            $registration['skills']['journal/SKILL.md'],
            $actual,
        );
        $this->assertSame($login['auth.json'], File::get("{$config}/auth.json"));
        $this->assertSame(0600, fileperms("{$config}/auth.json") & 0777);
        $this->assertProjectCommands($config.'/prompts');

        foreach (['push', 'clone', 'worktree'] as $tool) {
            $skill = "{$config}/.agents/skills/journal-{$tool}";
            $nameLine = "name: journal-{$tool}";
            $toolCommand = "project-tools.sh\" {$tool}";
            $this->assertStringContainsString($nameLine, File::get($skill.'/SKILL.md'));
            $this->assertStringContainsString($toolCommand, File::get($skill.'/SKILL.md'));
            $this->assertStringContainsString(self::IMPLICIT_INVOCATION_OFF, File::get($skill.'/agents/openai.yaml'));
        }

        $this->assertSame($hook, File::json("{$this->folder}/hook-payload"));
        $requests = File::get("{$this->folder}/requests.log");
        $this->assertStringContainsString('/hooks/codex', $requests);
        $this->assertStringContainsString("token_digest={$started['token']}", $requests);
        $this->assertStringNotContainsString('codex-local-fixture', $requests);
    }

    private function assertProjectCommands(string $folder): void
    {
        foreach (['push', 'clone', 'worktree'] as $tool) {
            $command = File::get("{$folder}/journal-{$tool}.md");
            $this->assertStringContainsString('description: ', $command);
            $toolCommand = "project-tools.sh\" {$tool}";
            $this->assertStringContainsString($toolCommand, $command);
            $this->assertStringContainsString('$ARGUMENTS', $command);
        }
    }

    public function test_terminal_wake_requires_a_session_token(): void
    {
        $this->post(route(self::WAKE_ROUTE))->assertUnauthorized();
    }

    public function test_terminal_wake_delivers_the_page_message_once_before_a_prompt(): void
    {
        [$headers] = $this->terminalWithWaitingMessage(self::BUILD_REQUEST);
        $wake = $this->post(route(self::WAKE_ROUTE), [], $headers)
            ->assertOk()->assertSeeText(self::BUILD_REQUEST);
        $hook = $this->playClaudeWake((string) $wake->getContent(), $headers);
        $this->assertSame(2, $hook->getExitCode());
        $this->assertSame('', $hook->getOutput());
        $this->assertSame($wake->getContent(), $hook->getErrorOutput());

        $this->recordedClaudeHook('prompt', $headers)->assertOk()
            ->assertDontSee(self::BUILD_REQUEST);
        $this->recordedClaudeHook('stop', $headers)->assertOk()
            ->assertDontSee(self::BUILD_REQUEST);
        $quiet = $this->post(route(self::WAKE_ROUTE), [], $headers)->assertNoContent();
        $hook = $this->playClaudeWake((string) $quiet->getContent(), $headers);
        $this->assertSame(0, $hook->getExitCode());
        $this->assertSame('', $hook->getErrorOutput());
    }

    /**
     * @param  array<string, string>  $headers
     */
    private function playClaudeWake(string $work, array $headers): Process
    {
        $origin = "{$this->folder}/origin";
        $token = str($headers['Authorization'])->after('Bearer ')->value();
        File::put($origin, url('/')."\n");
        File::put("{$this->folder}/wake-reply", $work);
        $script = base_path('resources/terminal/wait-for-work.sh');
        $hook = new Process(['sh', $script, 'hook'], $this->folder, [
            ...$this->environment(),
            'JOURNAL_ORIGIN_FILE' => $origin,
            'JOURNAL_TOKEN' => $token,
        ]);
        $hook->run();
        $this->assertStringContainsString($headers['Authorization'], File::get("{$this->folder}/wake-config"));
        $this->assertStringNotContainsString($token, File::get("{$this->folder}/requests.log"));

        return $hook;
    }

    public function test_a_prompt_that_arrives_first_can_read_the_message_without_a_second_delivery(): void
    {
        [$headers, $agent, $message, $inbox] = $this->terminalWithWaitingMessage(self::SECOND_BUILD_REQUEST);
        $this->recordedClaudeHook('prompt', $headers)->assertOk();
        $this->post(route(self::WAKE_ROUTE), [], $headers)->assertNoContent();
        $this->journal->runAsAgentId($agent, new ReadMessageCommand($inbox, $message));
        $this->recordedClaudeHook('stop', $headers)->assertOk()
            ->assertDontSee(self::SECOND_BUILD_REQUEST);
        $this->post(route(self::WAKE_ROUTE), [], $headers)->assertNoContent();
    }

    public function test_an_open_terminal_poll_returns_a_message_sent_during_the_wait(): void
    {
        [$headers, , $inbox] = $this->terminalForWake(2);
        Sleep::fake();
        Sleep::whenFakingSleep(fn () => $this->sendWhilePolling($inbox));

        try {
            $this->post(route(self::WAKE_ROUTE), [], $headers)->assertOk()->assertSeeText(self::SENT_DURING_WAIT);
            Sleep::assertSleptTimes(1);
        } finally {
            Sleep::fake(false);
        }
    }

    private function sendWhilePolling(string $inbox): void
    {
        $owner = ActorReference::of($this->journal->ownerUser());
        $authority = new OwnerAuthority('test');
        $actors = $this->app->make(CurrentActorSetter::class);
        $send = new SendMessageCommand($inbox, self::SENT_DURING_WAIT);
        $actors->within($owner, $authority, fn () => $this->journal->run($send));
    }

    /**
     * @return array{array<string, string>, string, string, string}
     */
    private function terminalWithWaitingMessage(string $body): array
    {
        [$headers, $agent, $inbox] = $this->terminalForWake(0);
        $message = $this->journal->asOwner(new SendMessageCommand($inbox, $body))->get()->id;

        return [$headers, $agent, $message, $inbox];
    }

    /**
     * @return array{array<string, string>, string, string}
     */
    private function terminalForWake(int $waitSeconds): array
    {
        $this->app->when(TerminalWake::class)->needs('$waitSeconds')->give(static fn () => $waitSeconds);
        $this->markAnotherMachine();
        $this->terminalAfter(
            fn (string $attempt) => $this->journal->asOwner(new ConfirmProjectExportAttemptCommand($attempt)),
        );
        $this->journal->installProfiles();

        $token = 'registered-claude-wake-session';
        $registration = $this->recordTerminal([
            ...self::REGISTRATION,
            'token_digest' => SessionToken::digestOf($token),
        ]);
        $headers = ['Authorization' => 'Bearer '.$token];
        $this->recordedClaudeHook('session start', $headers)->assertOk();
        $session = AgentSessionResolver::one($registration['session'])->resolve();
        $agent = AgentResolver::one($session->agent_id)->resolve();
        $members = InboxMemberGroup::of([ActorReference::of($agent), ActorReference::of($this->journal->ownerUser())]);
        $inbox = Inbox::query()->addressedTo($members)->first();
        $this->assertNotNull($inbox);

        return [$headers, $agent->id, $inbox->id];
    }

    /**
     * @param  array<string, string>  $headers
     * @return TestResponse<Response>
     */
    private function recordedClaudeHook(string $moment, array $headers): TestResponse
    {
        $recording = File::json(base_path('domain/Scripts/resources/recordings/claude-code.json'));

        return $this->postJson(route('hooks.reply', ['driver' => 'claude-code']), $recording[$moment], $headers);
    }

    private function fakeLogin(string $token): string
    {
        $signIn = new ClaudeTokenSignIn();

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
        $this->journal->asSystem(new RefreshSkillsCommand(), 'skill refresh');
        $projectSkill = "{$this->folder}/.claude/skills/local-review";
        File::ensureDirectoryExists($projectSkill, 0700, true);
        File::put("{$projectSkill}/SKILL.md", "# Local review\n");
        File::put(
            "{$this->folder}/.claude/settings.json",
            '{"hooks":{"SessionStart":[{"hooks":[{"command":"project-hook"}]}]}}',
        );
        $registration = $this->recordTerminal(self::REGISTRATION);

        File::put("{$this->folder}/platform", $platform);
        $child = "{$this->folder}/child";
        File::ensureDirectoryExists($child);
        $journal = new Process([$this->launcherPath(), 'claude'], $child, $this->environment(), null, 10);
        $journal->run();

        $this->assertSame(0, $journal->getExitCode(), $journal->getErrorOutput());
        $start = $this->programStart('claude');
        $config = $start['config'];
        $this->assertSame($this->linkFolder().'/'.$registration['session'], $config);
        $this->assertSame($config, $start['directory']);
        $this->assertSame($this->linkFolder().'/origin', $start['origin']);
        $this->assertSame($projectSkill, readlink("{$config}/skills/local-review"));
        $skills = $registration['skills'];
        $this->assertArrayHasKey('journal/SKILL.md', $skills);
        $this->assertSame($skills['journal/SKILL.md'], File::get("{$config}/skills/journal/SKILL.md"));
        $arguments = json_decode($start['arguments'], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('user', $arguments[array_search('--setting-sources', $arguments, true) + 1]);
        $this->assertContains('--add-dir', $arguments);
        $this->assertStringNotContainsString('project-hook', File::get("{$config}/settings.json"));
        $this->assertSame("{$config}/journal-mcp.json", $arguments[array_search('--mcp-config', $arguments, true) + 1]);
        $this->assertStringContainsString('/journal-hook.sh', File::get("{$config}/settings.json"));
        $this->assertStringContainsString("token_digest={$start['token']}", File::get("{$this->folder}/requests.log"));
        $version = File::json("{$this->folder}/bundle-version");
        $installed = $this->linkFolder()."/bundles/{$version['digest']}";
        $this->assertFileExists("{$installed}/launcher.sh");
        $this->assertFileExists("{$installed}/lib/menu.sh");
        $this->assertFileExists("{$installed}/menus/new-chat.json");
        $this->assertDirectoryDoesNotExist($this->linkFolder()."/bundles/.lock.{$version['digest']}");
        $this->assertDirectoryDoesNotExist("{$this->folder}/home/.agent-journal/bundles");

        return $config;
    }

    /**
     * @param  array<string, string>  $request
     * @return array{session: string, skills: array<string, string>}
     */
    private function recordTerminal(array $request): array
    {
        $headers = ['Authorization' => 'Bearer '.self::HOST_KEY];
        $version = $this->get(route('terminal.bundle'), $headers)->assertOk();
        $bundle = $this->get(route('terminal.bundle-content', ['digest' => $version->json('digest')]), $headers);
        File::put("{$this->folder}/bundle-version", (string) $version->getContent());
        File::put("{$this->folder}/bundle.tar", (string) $bundle->assertOk()->getContent());
        $registration = $this->postJson(route('terminal.sessions'), $request, $headers)->assertOk();
        File::put("{$this->folder}/terminal-session", (string) $registration->getContent());

        return $registration->json();
    }

    /**
     * What the terminal program was started with: its arguments, its config folder, its origin file and its token's
     * digest.
     *
     * @return array<string, string>
     */
    private function programStart(string $program): array
    {
        $lines = File::lines("{$this->folder}/{$program}-start")->filter()->values()->all();
        $pairs = array_map(fn (string $line) => explode(' ', $line, 2), $lines);

        return array_column($pairs, 1, 0);
    }

    public function test_a_journal_command_that_runs_project_scripts_is_kept_and_the_folder_links(): void
    {
        $this->markAnotherMachine();
        $otherCommand = File::get(base_path('tests/Deprecated/Fixtures/Installation/other-journal-command.sh'));
        File::ensureDirectoryExists(dirname($this->launcherPath()));
        File::put($this->launcherPath(), $otherCommand);
        chmod($this->launcherPath(), 0755);

        $terminal = $this->terminalAfter(
            fn (string $attempt) => $this->journal->asOwner(new ConfirmProjectExportAttemptCommand($attempt)),
        );

        $this->assertSame(0, $terminal->getExitCode(), $terminal->getErrorOutput());
        $this->assertFileExists("{$this->linkFolder()}/key");
        $this->assertFileExists("{$this->folder}/.journal/journal");
        $this->assertSame($otherCommand, File::get($this->launcherPath()));
    }

    public function test_a_refused_folder_on_another_machine_drops_its_key(): void
    {
        $this->markAnotherMachine();

        $this->terminalAfter(
            fn (string $attempt) => $this->journal->asOwner(new CancelProjectExportAttemptCommand($attempt)),
        );

        $this->assertFileDoesNotExist("{$this->linkFolder()}/key");
        $this->assertSame([], glob("{$this->linkFolder()}/.key.pending.*"));
        $this->assertFileDoesNotExist($this->launcherPath());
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
        $server = preg_replace('#^https?://#', '', $origin);

        return "{$this->folder}/.journal/{$server}";
    }

    private function launcherPath(): string
    {
        return "{$this->folder}/home/.local/bin/journal";
    }

    /**
     * @return array<string, string>
     */
    private function environment(): array
    {
        $docker = new MockDocker($this->folder);
        $environment = $docker->environment();
        $home = "{$this->folder}/home";
        $environment['HOME'] = $home;
        $environment['PATH'] = "{$home}/.local/bin:".$environment['PATH'];

        return $environment;
    }

    /** @param Closure(string): mixed $decide */
    private function terminalAfter(Closure $decide): Process
    {
        $codes = $this->app->make(OneTimeCode::class);
        $code = $codes->make();
        $digest = $codes->digestOf($code);
        $attempt = $this->journal->asOwner(new IssueProjectExportAttemptCommand($digest))->get()->id;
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
        File::put("{$this->folder}/folder-report-code", (string) $reported->getStatusCode());
        File::put("{$this->folder}/folder-waiting", (string) $waiting->getContent());
        File::put("{$this->folder}/folder-decision", (string) $decision->getContent());

        $terminal = new Process(['sh'], $this->folder, $this->environment(), (string) $script->getContent(), 5);
        $terminal->run();
        $log = File::get("{$this->folder}/requests.log");

        $this->assertSame(2, substr_count($log, '/connections/projects/folder-report-status'));
        $this->assertStringContainsString(route('connections.projects'), $terminal->getErrorOutput());
        $this->assertStringNotContainsString($code, $terminal->getOutput().$terminal->getErrorOutput().$log);

        return $terminal;
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
