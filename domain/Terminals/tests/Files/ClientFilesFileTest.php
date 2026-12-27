<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Files;

use Domain\Terminals\Files\ClientFilesFile;
use Domain\Terminals\Tests\Support\BundlesWaiter;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MockServer;
use Tests\Support\Terminal\CopiesClient;

#[TestSubject(ClientFilesFile::class)]
final class ClientFilesFileTest extends EngineTestCase
{
    use BundlesWaiter;
    use CopiesClient;

    private const string UNANSWERED_ORIGIN = 'http://127.0.0.1:9';

    private const string COMMIT = '0123456789abcdef0123456789abcdef01234567';

    private const string BEARER = 'Bearer ';

    private const string WAKE_LINE = 'A message waits for you.';

    private const string QUEUED_FOR_THREAD = 'queue --thread thread-1 --message ';

    private const string TYPED_AROUND_UNSENT = 'half<<<<A message waits.|half';

    private const string EDITED_AROUND_UNSENT = "tmux 3.6b\e\\<<<<A message waits.|half";

    private string $waiterFolder = '';

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->waiterFolder);

        parent::tearDown();
    }

    public function test_the_journal_command_runs_the_installed_client_registers_the_chat_and_starts_the_driver(): void
    {
        $home = sys_get_temp_dir().'/terminal-'.Str::random(8);
        $project = "{$home}/project";
        $server = "{$project}/.journal/stand-in";

        $result = $this->runInstalledJournal($home, []);

        $this->assertTrue($result->successful(), $result->errorOutput());

        $report = File::json("{$home}/report.json");

        $this->assertSame(self::BEARER.str_repeat('b', 64), $report['authorization']);

        $this->assertSame(['claude', 'sonnet', 'medium', 'off'], [
            $report['fields']['command'],
            $report['fields']['model'],
            $report['fields']['effort'],
            $report['fields']['skip'],
        ]);

        $ran = explode("\n", trim(File::get("{$home}/driver-ran")));

        $this->assertContains('sonnet', $ran);
        $this->assertContains("config={$server}/chats/01kterminalchat", $ran);
        $this->assertContains('login=', $ran);
        $this->assertFileDoesNotExist("{$server}/chats/01kterminalchat/.credentials.json");
        $this->assertContains("folder={$project}", $ran);
        $this->assertDirectoryExists("{$server}/chats/01kterminalchat");

        $token = Str::of(implode("\n", $ran))->match('/^token=(.+)$/m')->toString();

        $this->assertSame($report['fields']['token_digest'], hash('sha256', $token));
    }

    public function test_a_chat_started_in_the_terminal_opens_its_page_in_the_browser(): void
    {
        $home = sys_get_temp_dir().'/terminal-'.Str::random(8);

        $result = $this->runInstalledJournal($home, []);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame('http://journal.test/chats/01kterminalchat', trim(File::get("{$home}/opened")));
    }

    public function test_a_driver_and_options_on_the_command_line_start_without_a_screen(): void
    {
        $home = sys_get_temp_dir().'/terminal-'.Str::random(8);

        $result = $this->runInstalledJournal($home, ['codex', '--model', 'gpt-6.1-terra']);

        $this->assertTrue($result->successful(), $result->errorOutput());

        $fields = File::json("{$home}/report.json")['fields'];

        $this->assertSame('codex', $fields['command']);
        $this->assertSame('gpt-6.1-terra', $fields['model']);
        $this->assertFileExists("{$home}/driver-ran");
    }

    public function test_an_unknown_driver_starts_nothing(): void
    {
        $home = sys_get_temp_dir().'/terminal-'.Str::random(8);

        $result = $this->runInstalledJournal($home, ['nothing']);

        $this->assertFalse($result->successful());
        $this->assertStringContainsString('nothing', $result->errorOutput());
        $this->assertFileDoesNotExist("{$home}/report.json");
    }

    public function test_typing_journal_in_a_driver_never_reaches_the_journal_or_the_model(): void
    {
        $hook = base_path('app/Drivers/resources/journal-hook.sh');
        $prompt = json_encode(['prompt' => '/journal'], JSON_THROW_ON_ERROR);

        $withoutLauncher = Process::env(
            ['JOURNAL_ORIGIN_FILE' => '/nowhere', 'JOURNAL_BUNDLE' => base_path('resources/terminal')],
        )
            ->input($prompt)
            ->run(['sh', $hook, 'claude', 'UserPromptSubmit']);

        $withSwitchKey = Process::env([
            'JOURNAL_ORIGIN_FILE' => '/nowhere',
            'JOURNAL_BUNDLE' => base_path('resources/terminal'),
            'JOURNAL_SWITCH_KEY' => 'F5',
        ])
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

        File::put("{$server}/origin", self::UNANSWERED_ORIGIN."\n");
        File::ensureDirectoryExists("{$home}/data/journal");

        File::put(
            "{$home}/data/journal/linked-folders",
            realpath($project)."\tstand-in\t".self::UNANSWERED_ORIGIN."\n",
        );

        File::put("{$server}/key", str_repeat('b', 64)."\n");

        File::copy(base_path('domain/Projects/resources/terminal/journal-command.sh'), "{$project}/.journal/journal");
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
            ->run([
                'sh',
                '-c',
                $installer,
                'install-client',
                base_path(),
                self::COMMIT,
                'file:///nowhere',
                'version-6',
            ])
            ->throw();

        $result = Process::path($project)->env($environment)->run(['sh', '.journal/journal']);

        $this->assertSame(1, $result->exitCode());
        $this->assertStringContainsString(self::UNANSWERED_ORIGIN, $result->errorOutput());
        $this->assertFileDoesNotExist("{$home}/claude-ran");
    }

    public function test_the_display_ends_with_the_driver_also_when_no_key_is_pressed(): void
    {
        $result = $this->runBehindDisplay('none');

        $this->assertSame(7, $result->exitCode(), $result->errorOutput());
        $this->assertStringContainsString('started', $result->output());
        $this->assertStringNotContainsString("\033[?1049l", $result->output());
    }

    public function test_what_a_driver_writes_behind_the_settings_shows_once_they_are_left(): void
    {
        $result = $this->runBehindDisplay('switch');
        $afterSettings = Str::after($result->output(), 'left');

        $this->assertSame(7, $result->exitCode(), $result->errorOutput());
        $this->assertStringContainsString('hidden', $afterSettings);
    }

    public function test_a_request_for_the_settings_shows_them_as_the_switch_key_does(): void
    {
        $result = $this->runBehindDisplay('request');
        $afterSettings = Str::after($result->output(), 'left');

        $this->assertSame(7, $result->exitCode(), $result->errorOutput());
        $this->assertStringContainsString('settings', $result->output());
        $this->assertStringContainsString('hidden', $afterSettings);
    }

    public function test_typing_journal_leaves_a_request_for_the_display_where_one_runs(): void
    {
        $folder = sys_get_temp_dir().'/display-'.Str::random(8);
        $hook = base_path('app/Drivers/resources/journal-hook.sh');
        $prompt = json_encode(['prompt' => '/journal'], JSON_THROW_ON_ERROR);

        File::copyDirectory(resource_path('terminal/lib'), "{$folder}/lib");
        File::copy(base_path('resources/terminal/texts.tsv'), "{$folder}/texts.tsv");

        $result = Process::env([
            'JOURNAL_ORIGIN_FILE' => '/nowhere',
            'JOURNAL_DISPLAY_FOLDER' => $folder,
            'JOURNAL_BUNDLE' => $folder,
            'JOURNAL_SWITCH_KEY' => 'F5',
        ])->input($prompt)->run(['sh', $hook, 'claude', 'UserPromptSubmit']);

        $requested = File::exists("{$folder}/open-settings");

        File::deleteDirectory($folder);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame('block', json_decode($result->output(), true)['decision']);
        $this->assertTrue($requested);
    }

    public function test_the_settings_hint_uses_the_bundles_text(): void
    {
        $folder = sys_get_temp_dir().'/display-'.Str::random(8);
        $hook = base_path('app/Drivers/resources/journal-hook.sh');
        $prompt = json_encode(['prompt' => '/journal'], JSON_THROW_ON_ERROR);

        File::copyDirectory(resource_path('terminal/lib'), "{$folder}/lib");
        File::put("{$folder}/texts.tsv", "hook.settings_key\tLocalized :key\n");

        $result = Process::env(['JOURNAL_BUNDLE' => $folder, 'JOURNAL_SWITCH_KEY' => 'F5'])
            ->input($prompt)->run(['sh', $hook, 'claude', 'UserPromptSubmit']);

        File::deleteDirectory($folder);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame('Localized F5', json_decode($result->output(), true)['reason']);
    }

    public function test_a_paste_that_holds_the_bytes_of_the_switch_key_goes_to_the_driver_whole(): void
    {
        $result = $this->runBehindDisplay('paste');

        $this->assertSame(7, $result->exitCode(), $result->errorOutput());
        $this->assertStringContainsString('^[200~before^[24~after^[201~', $result->output());
        $this->assertStringNotContainsString('settings', $result->output());
    }

    public function test_the_text_typed_around_the_switch_key_reaches_the_driver(): void
    {
        $result = $this->runBehindDisplay('around');

        $this->assertSame(7, $result->exitCode(), $result->errorOutput());
        $this->assertStringContainsString('settings', $result->output());
        $this->assertStringContainsString('typedmore', $result->output());
    }

    public function test_the_display_types_the_waiting_line_around_the_unsent_text(): void
    {
        $result = $this->runBehindDisplay('typing');

        $this->assertSame(7, $result->exitCode(), $result->errorOutput());
        $this->assertStringContainsString(self::TYPED_AROUND_UNSENT, $result->output());
    }

    public function test_the_unsent_text_leaves_out_erased_keys_escape_sequences_and_the_terminals_replies(): void
    {
        $result = $this->runBehindDisplay('editing');

        $this->assertSame(7, $result->exitCode(), $result->errorOutput());
        $this->assertStringContainsString(self::EDITED_AROUND_UNSENT, $result->output());
    }

    public function test_the_display_marks_an_escape_of_the_user_until_it_typed_the_next_line(): void
    {
        $result = $this->runBehindDisplay('escape');

        $this->assertStringContainsString('marked', $result->output());
        $this->assertStringContainsString('cleared', $result->output());
    }

    public function test_the_waiter_leaves_the_line_for_claudes_channel_once_the_channel_is_open(): void
    {
        $result = $this->runWaiter('claude', 'channel', isChannelOpen: true);

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
        $this->assertSame(self::WAKE_LINE, File::get("{$this->waiterFolder}/channel-line"));
    }

    public function test_the_waiter_uses_claudes_background_hook_while_no_channel_is_open(): void
    {
        $result = $this->runWaiter('claude', 'channel');

        $this->assertSame(2, $result->exitCode());
        $this->assertSame(self::WAKE_LINE, $result->errorOutput());
    }

    public function test_the_channel_replies_to_claude_and_passes_the_waiting_line_on_as_an_event(): void
    {
        $folder = $this->waiterFolder = sys_get_temp_dir().'/channel-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        File::put("{$folder}/channel-line", self::WAKE_LINE);

        File::put("{$folder}/requests", implode("\n", [
            '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{}}',
            '{"jsonrpc":"2.0","method":"notifications/initialized"}',
            '{"jsonrpc":"2.0","id":2,"method":"tools/list"}',
        ])."\n");

        $channel = base_path('resources/terminal-drivers/claude/journal-channel.sh');

        $result = Process::timeout(20)->run([
            'sh',
            '-c',
            '(cat "$1"; sleep 2) | sh "$2" "$3"',
            'sh',
            "{$folder}/requests",
            $channel,
            $folder,
        ]);

        $messages = array_map(self::decoded(...), array_filter(explode("\n", $result->output())));
        $byMethod = array_column($messages, null, 'method');
        $byId = array_column($messages, null, 'id');

        $this->assertSame([], $byId[1]['result']['capabilities']['experimental']['claude/channel']);
        $this->assertSame([], $byId[2]['result']['tools']);
        $this->assertSame(self::WAKE_LINE, $byMethod['notifications/claude/channel']['params']['content']);
    }

    public function test_the_waiter_ends_claudes_background_hook_with_the_line_when_that_way_is_chosen(): void
    {
        $result = $this->runWaiter('claude', 'background_hook');

        $this->assertSame(2, $result->exitCode());
        $this->assertSame(self::WAKE_LINE, $result->errorOutput());
    }

    public function test_an_interrupt_asks_the_display_to_press_escape_and_wakes_nothing_without_one(): void
    {
        $behind = $this->runWaiter('codex', 'interrupt', isBehindDisplay: true);

        $this->assertSame(0, $behind->exitCode(), $behind->errorOutput());
        $this->assertFileExists("{$this->waiterFolder}/display/interrupt");
        $this->assertFileExists("{$this->waiterFolder}/display/interrupted");
        $this->assertFileDoesNotExist("{$this->waiterFolder}/codex.log");

        $alone = $this->runWaiter('codex', 'interrupt');

        $this->assertSame(0, $alone->exitCode(), $alone->errorOutput());
        $this->assertFileDoesNotExist("{$this->waiterFolder}/codex.log");
    }

    public function test_the_waiter_queues_the_line_for_codex_when_that_way_is_chosen(): void
    {
        $result = $this->runWaiter('codex', 'queue');

        $queued = File::get("{$this->waiterFolder}/codex.log");

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
        $this->assertStringContainsString(self::QUEUED_FOR_THREAD.self::WAKE_LINE, $queued);
    }

    public function test_the_line_is_typed_for_codex_while_it_has_no_thread_to_queue_for(): void
    {
        $result = $this->runWaiter('codex', 'queue', isBehindDisplay: true, hasThread: false);

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
        $this->assertFileDoesNotExist("{$this->waiterFolder}/codex.log");
        $this->assertSame(self::WAKE_LINE, File::get("{$this->waiterFolder}/display/wake-line"));
    }

    #[TestWith(['unsent', 'half a line'])]
    #[TestWith(['interrupted', ''])]
    public function test_the_line_is_typed_for_codex_while_it_holds_its_queue(string $mark, string $content): void
    {
        $result = $this->runWaiter('codex', 'queue', isBehindDisplay: true, displayFiles: [$mark => $content]);

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
        $this->assertFileDoesNotExist("{$this->waiterFolder}/codex.log");
        $this->assertSame(self::WAKE_LINE, File::get("{$this->waiterFolder}/display/wake-line"));
    }

    public function test_a_channel_named_for_codex_falls_back_to_its_queue_as_codex_has_no_channel(): void
    {
        $result = $this->runWaiter('codex', 'channel', isChannelOpen: true);

        $queued = File::get("{$this->waiterFolder}/codex.log");

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
        $this->assertStringContainsString(self::QUEUED_FOR_THREAD.self::WAKE_LINE, $queued);
    }

    /**
     * Runs a driver behind the terminal display and gives what the terminal showed; run.sh of the fixtures names the keys.
     */
    private function runBehindDisplay(string $keys): ProcessResult
    {
        $folder = sys_get_temp_dir().'/display-'.Str::random(8);
        $client = $this->clientIn($folder);
        $fixtures = base_path('tests/Fixtures/Terminals/display');

        File::copy("{$fixtures}/settings.sh", "{$client}/settings-screen.sh");

        chmod("{$client}/run-provider.sh", 0755);

        $result = Process::timeout(15)
            ->env([
                'KEYS' => $keys,
                'JOURNAL_SWITCH_KEY' => 'F12',
            ])
            ->run(['sh', "{$fixtures}/run.sh", $client, "{$fixtures}/driver.sh"]);

        File::deleteDirectory($folder);

        return $result;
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
        $router = base_path('tests/Fixtures/Terminals/terminal-journal.php');

        $journal = MockServer::start($router, ['REPORT_FILE' => "{$home}/report.json"]);

        $server = "{$project}/.journal/stand-in";

        File::ensureDirectoryExists($server);

        File::put("{$server}/origin", $journal->address()."\n");
        File::ensureDirectoryExists("{$home}/data/journal");

        File::put("{$home}/data/journal/linked-folders", realpath($project)."\tstand-in\t".$journal->address()."\n");
        File::put("{$server}/key", str_repeat('b', 64)."\n");

        File::copy(base_path('domain/Projects/resources/terminal/journal-command.sh'), "{$project}/.journal/journal");
        File::ensureDirectoryExists("{$home}/bin");

        $driver = "#!/bin/sh\nprintf '%s\\n' \"\$@\" \"config=\$CLAUDE_CONFIG_DIR\" \"login=\${CLAUDE_SECURESTORAGE_CONFIG_DIR-of the chat}\" \"folder=\$PWD\" \"token=\$JOURNAL_TOKEN\" > \"\$HOME/driver-ran\"\n";

        foreach (['claude', 'codex'] as $command) {
            File::put("{$home}/bin/{$command}", $driver);

            chmod("{$home}/bin/{$command}", 0755);
        }

        File::put("{$home}/bin/xdg-open", "#!/bin/sh\nprintf '%s\\n' \"\$1\" > \"\$HOME/opened\"\n");

        chmod("{$home}/bin/xdg-open", 0755);

        $path = "{$home}/bin:".getenv('PATH');

        $environment = [
            'HOME' => $home,
            'PATH' => $path,
            'XDG_STATE_HOME' => "{$home}/state",
            'XDG_DATA_HOME' => "{$home}/data",
            'DISPLAY' => ':0',
        ];

        $installer = '. installer/lib/client.sh && install_client "$1" "$2" "$3" "$4"';

        Process::path(base_path())
            ->env($environment)
            ->run([
                'sh',
                '-c',
                $installer,
                'install-client',
                base_path(),
                self::COMMIT,
                'file:///nowhere',
                'version-6',
            ])
            ->throw();

        $result = Process::path($project)->env($environment)->run(['sh', '.journal/journal', ...$arguments]);

        $journal->stop();

        return $result;
    }

    /**
     * Runs the waiter beside the driver against a mock journal that names the way once, with a codex that writes what
     * it was asked into codex.log of the waiter's folder, and with a display folder beside it when it runs behind one.
     *
     * @param  array<string, string>  $displayFiles  what the display folder holds, by the name of the file
     */
    private function runWaiter(
        string $driver,
        string $deliveryMethod,
        bool $isChannelOpen = false,
        bool $isBehindDisplay = false,
        bool $hasThread = true,
        array $displayFiles = [],
    ): ProcessResult {
        $folder = $this->waiterFolder = sys_get_temp_dir().'/waiter-'.Str::random(8);

        File::ensureDirectoryExists($folder);

        if ($isChannelOpen) {
            File::put("{$folder}/channel-open", '');
        }

        File::ensureDirectoryExists("{$folder}/bin");

        if ($hasThread) {
            File::put("{$folder}/session", 'thread-1');
        }

        File::put("{$folder}/bin/codex", "#!/bin/sh\necho \"\$*\" >> {$folder}/codex.log\n");
        File::put("{$folder}/bin/sleep", "#!/bin/sh\nexec /bin/sleep 0.05\n");

        chmod("{$folder}/bin/codex", 0755);
        chmod("{$folder}/bin/sleep", 0755);

        $journal = MockServer::start(base_path('tests/Fixtures/TerminalWake/wake-journal.php'), [
            'WAKE_WAY' => $deliveryMethod,
            'ASKED_FILE' => "{$folder}/asked",
        ]);

        File::put("{$folder}/origin", $journal->address()."\n");

        $environment = [
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => 'a-token',
            'PATH' => "{$folder}/bin:/usr/bin:/bin",
        ];

        if ($isBehindDisplay) {
            File::ensureDirectoryExists("{$folder}/display");

            foreach ($displayFiles as $name => $content) {
                File::put("{$folder}/display/{$name}", $content);
            }

            $environment['JOURNAL_DISPLAY_FOLDER'] = "{$folder}/display";
        }

        try {
            return Process::timeout(20)->env($environment)->run([
                'sh',
                $this->waiterIn($folder, $driver),
                $driver,
                $folder,
            ]);
        } finally {
            $journal->stop();
        }
    }

    /**
     * One message the channel wrote, as an array.
     *
     * @param  string  $message
     * @return array<string, mixed>
     */
    private static function decoded(string $message): array
    {
        return json_decode($message, true, flags: JSON_THROW_ON_ERROR);
    }
}
