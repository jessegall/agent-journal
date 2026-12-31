<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Illuminate\Support\Facades\File;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\RecordedDocker;

/**
 * The journal command's launcher, run for real: the chat's driver folder, the flags typed after journal, the name and
 * separate copy of a start, and the start screen's reads, leaving and refused or unreachable starts.
 */
#[TestSubject('domain/Terminals/resources/terminal/launcher.sh')]
final class LauncherScriptTest extends EngineTestCase
{
    /**
     * The value of --chrome the fixture types, with a space in it.
     */
    private const string CHROME_VALUE = 'a b';

    /**
     * The argument after -- the fixture types, with a space in it.
     */
    private const string RAW_VALUE = 'x y';

    /**
     * The name the fixture's start screen gives the chat.
     */
    private const string CHAT_NAME = 'My chat';

    /**
     * The machine's own git, which a separate copy needs and the world leaves off its PATH.
     */
    private const string GIT_EXECUTABLE = "#!/bin/sh\nexec /usr/bin/git \"\$@\"\n";

    /**
     * The name the fixture's settings give the journal.
     */
    private const string APP_NAME = 'Team Journal';

    /**
     * The status a start screen that is left with Esc ends with.
     */
    private const int LEFT = 130;

    /**
     * The title of the newer past session the fixture writes.
     */
    private const string SESSION_TITLE = 'Fix the login';

    /**
     * The last prompt of both past sessions the fixture writes, over two lines.
     */
    private const string SESSION_PROMPT = "Run the\ntests";

    private RecordedDocker|null $docker = null;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->docker?->stop();

        parent::tearDown();
    }

    // ----------[ Chat folder ]----------

    public function test_claude_runs_in_a_chat_folder_of_the_project_with_only_the_journals_settings(): void
    {
        $home = $this->startIn('claude');
        $arguments = explode("\n", trim((string) file_get_contents("{$home}/args"), "\n"));
        $config = "{$home}/project/.journal/server/chats/chatone";

        $this->assertContains("config={$config}", $arguments);
        $this->assertSame('user', $arguments[(int) array_search('--setting-sources', $arguments, true) + 1]);
        $this->assertContains('--append-system-prompt', $arguments);
        $this->assertFileExists("{$config}/settings.json");
        $this->assertSame("mine\n", file_get_contents("{$config}/skills/mine/SKILL.md"));
        $this->assertDirectoryDoesNotExist("{$home}/.local/state/journal");
    }

    public function test_claude_gets_the_instructions_of_the_project_with_only_its_own_files_filled_in(): void
    {
        $home = $this->startIn('claude');

        $expected = implode("\n", [
            __('terminals.terminal_texts.launcher.project_instructions', ['file' => 'CLAUDE.md']),
            '',
            'Write every date as 24 December.',
            'Round no amount.',
            'See `@AGENTS.md` and `@gone.md` `@../outside.md` `@link.md` `@~/outside.md`',
            '',
            __('terminals.terminal_texts.launcher.project_instructions', ['file' => 'CLAUDE.local.md']),
            '',
            'Only on this machine.',
            '',
            '',
        ]);

        $import = trim((string) file_get_contents("{$home}/project/.journal/server/chats/chatone/CLAUDE.md"));

        $this->assertStringEndsWith('/.journal/server/session-folders/chatone/CLAUDE.md', $import);
        $this->assertSame($expected, (string) file_get_contents(substr($import, 1)));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function codexSkillFolders(): array
    {
        return [
            'agents' => ['shared'],
            'codex' => ['coded'],
        ];
    }

    public function test_codex_gets_each_project_tool_as_a_skill_it_runs_only_when_asked(): void
    {
        $home = $this->startIn('codex');
        $config = "{$home}/project/.journal/server/chats/chatone";

        $this->assertFileExists("{$config}/skills/journal-send/SKILL.md");
        $this->assertFileExists("{$config}/skills/journal-send/agents/openai.yaml");
    }

    public function test_claude_gets_each_project_tool_as_a_command_and_no_skill_of_it(): void
    {
        $home = $this->startIn('claude');
        $config = "{$home}/project/.journal/server/chats/chatone";

        $this->assertFileExists("{$config}/commands/journal-send.md");
        $this->assertDirectoryDoesNotExist("{$config}/skills/journal-send");
    }

    #[DataProvider('codexSkillFolders')]
    public function test_codex_gets_the_projects_skills_in_its_chat_folder(string $skill): void
    {
        $home = $this->startIn('codex');
        $config = "{$home}/project/.journal/server/chats/chatone";
        $actual = file_get_contents("{$config}/skills/{$skill}/SKILL.md");

        $this->assertSame("{$skill}\n", $actual);

        $haystack = explode("\n", trim((string) file_get_contents("{$home}/args"), "\n"));

        $this->assertContains(
            "config={$config}",
            $haystack,
        );
    }

    public function test_the_project_skill_folders_stay_as_they_were(): void
    {
        $home = $this->startIn('claude');

        $actual = array_values(array_diff(scandir("{$home}/project/.claude/skills/mine") ?: [], ['.', '..']));

        $this->assertSame(['SKILL.md'], $actual);
    }

    // ----------[ Driver flags ]----------

    public function test_every_flag_but_model_and_effort_reaches_the_driver_unchanged_and_in_order(): void
    {
        $arguments = $this->argumentsOf('claude', '--dangerously-skip-permissions');
        $applied = (int) array_search('--model', $arguments, true);

        $this->assertSame(
            [
                '--model',
                'sonnet',
                '--effort',
                'high',
                '--append-system-prompt',
                __('terminals.terminal_texts.launcher.chat_instructions'),
                '--dangerously-skip-permissions',
                '--chrome',
                self::CHROME_VALUE,
                '--',
                '--raw',
                self::RAW_VALUE,
            ],
            array_slice($arguments, $applied),
        );
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function drivers(): array
    {
        return [
            'claude' => ['claude', '--dangerously-skip-permissions'],
            'codex' => ['codex', '--dangerously-bypass-approvals-and-sandbox'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function driverNames(): array
    {
        return [
            'claude' => ['claude'],
            'codex' => ['codex'],
        ];
    }

    #[DataProvider('driverNames')]
    public function test_the_driver_gets_the_context_reader_its_own_start_file_names(string $driver): void
    {
        $this->argumentsOf($driver, '');

        $reader = trim((string) file_get_contents("{$this->docker->home}/reader"));

        $sharedFiles = $this->app->make(AccountProviderRegistry::class)->of($driver)->files()->sharedTerminalFiles();

        $this->assertArrayHasKey(basename($reader), $sharedFiles);
    }

    #[DataProvider('drivers')]
    public function test_the_switch_on_gives_the_driver_its_flag_once(string $driver, string $flag): void
    {
        $arguments = $this->argumentsOf($driver, $flag);

        $this->assertSame(1, count(array_keys($arguments, $flag, true)));

        $this->assertSame([
            '--chrome',
            self::CHROME_VALUE,
            '--',
            '--raw',
            self::RAW_VALUE,
        ], array_slice($arguments, -5));
    }

    public function test_claude_kept_from_the_web_starts_without_its_web_tools(): void
    {
        $webFlag = $this->app->make(AccountProviderRegistry::class)->of('claude')->withoutWebFlag();

        $kept = $this->argumentsOf('claude', '', $webFlag);
        $keptHome = $this->docker->home;
        $free = $this->argumentsOf('claude', '');

        $this->assertCount(1, array_keys($kept, $webFlag, true));

        $this->assertSame(
            str_replace($this->docker->home, $keptHome, $free),
            array_values(array_diff($kept, [$webFlag])),
        );
    }

    public function test_claude_in_a_terminal_goes_on_with_the_other_models_when_its_own_is_overloaded(): void
    {
        $arguments = $this->argumentsOf('claude', '', otherModels: 'sonnet,haiku');
        $place = (int) array_search('--fallback-model', $arguments, true);

        $this->assertSame('sonnet,haiku', $arguments[$place + 1]);
        $this->assertNotContains('--fallback-model', $this->argumentsOf('claude', ''));
    }

    public function test_claude_starts_without_a_memory_of_files_of_its_own(): void
    {
        $settings = File::json(base_path('resources/terminal-drivers/claude/claude-settings.json'));

        $this->assertFalse($settings['autoMemoryEnabled']);
    }

    public function test_codex_reads_the_effort_from_the_settings_of_its_chat_and_from_no_option(): void
    {
        $arguments = $this->argumentsOf('codex', '');

        $this->assertSame([], preg_grep('/^(-c|--config)(=|$)/', $arguments));

        $this->assertSame(
            "model_reasoning_effort = \"high\"\nsandbox_mode = \"workspace-write\"\n[features]\nhooks = true\n",
            file_get_contents("{$this->docker->home}/config/config.toml"),
        );
    }

    /**
     * @param  string  $window
     * @param  int|null  $written  the window for every model
     * @param  array<string, int>  $ofModel  what is left of the choice for one model
     */
    #[TestWith(['0', null, []])]
    #[TestWith(['600000', 600_000, []])]
    #[TestWith(['', null, ['autoCompactWindow' => 900_000]])]
    public function test_claude_starts_with_the_window_chosen_for_its_agent_and_else_with_its_own(
        string $window,
        int|null $written,
        array $ofModel,
    ): void {
        $this->argumentsOf('claude', '', compactWindow: $window);

        $settings = File::json("{$this->docker->home}/config/settings.json");

        $this->assertSame($written, $settings['autoCompactWindow'] ?? null);
        $this->assertSame($ofModel, $settings['modelSettings']['opus']);
        $this->assertTrue($settings['skipDangerousModePermissionPrompt']);
    }

    public function test_codex_starts_with_the_window_chosen_for_its_agent(): void
    {
        $this->argumentsOf('codex', '', compactWindow: '200000');

        $this->assertStringContainsString(
            'model_auto_compact_token_limit = 200000',
            File::get("{$this->docker->home}/config/config.toml"),
        );
    }

    #[TestWith(['service_tier = "fast"', true])]
    #[TestWith(['notify = ["other-program"]', false])]
    public function test_the_fast_mode_of_the_last_run_with_codex_stays_on(string $choice, bool $isKept): void
    {
        $this->argumentsOf('codex', '', lastChoice: $choice);

        $settings = explode("\n", File::get("{$this->docker->home}/config/config.toml"));

        $this->assertSame($isKept, in_array($choice, $settings, true));
    }

    public function test_a_codex_that_may_not_search_the_web_reads_so_from_the_settings_of_its_chat(): void
    {
        $webFlag = $this->app->make(AccountProviderRegistry::class)->of('codex')->withoutWebFlag();

        $arguments = $this->argumentsOf('codex', '', $webFlag);

        $this->assertSame([], preg_grep('/^(-c|--config)(=|$)/', $arguments));

        $this->assertStringContainsString(
            "web_search = \"disabled\"\n[features]",
            (string) file_get_contents("{$this->docker->home}/config/config.toml"),
        );
    }

    #[DataProvider('drivers')]
    public function test_the_switch_off_leaves_out_the_flag_even_when_typed(string $driver, string $flag): void
    {
        $arguments = $this->argumentsOf($driver, '');

        $this->assertNotContains($flag, $arguments);
        $this->assertNotContains('--dangerously-skip-permissions', $arguments);

        $this->assertSame([
            '--chrome',
            self::CHROME_VALUE,
            '--',
            '--raw',
            self::RAW_VALUE,
        ], array_slice($arguments, -5));
    }

    // ----------[ Name and copy ]----------

    public function test_the_name_the_screen_gave_is_kept_and_an_empty_one_gets_the_folder_name(): void
    {
        $home = $this->runNameAndCopy();

        $this->assertSame(self::CHAT_NAME, trim((string) file_get_contents("{$home}/named")));
        $this->assertSame('project', trim((string) file_get_contents("{$home}/unnamed")));
    }

    public function test_a_separate_copy_is_a_worktree_in_the_journal_folder_of_the_user_named_as_the_project(): void
    {
        $home = $this->runNameAndCopy();

        $copy = trim((string) file_get_contents("{$home}/copy"));

        $this->assertStringContainsString('/.local/share/journal/worktrees/', $copy);
        $this->assertSame('project', basename($copy));
        $this->assertSame('true', trim((string) file_get_contents("{$home}/copy-is-worktree")));
    }

    // ----------[ Start screen ]----------

    public function test_a_read_that_a_choice_overtook_is_dropped(): void
    {
        $home = $this->runStartScreen('stale_refresh');

        $this->assertSame('new', $this->written($home, 'model'));
    }

    public function test_the_terminal_actions_fetch_and_post_screens_at_the_named_target(): void
    {
        $home = $this->runStartScreen('screen_actions');

        $this->assertSame("3\n4", $this->written($home, 'status'));
        $this->assertSame("first\nsecond", $this->written($home, 'revisions'));
    }

    public function test_leaving_the_start_screen_ends_quietly(): void
    {
        $home = $this->runStartScreen('esc');

        $this->assertSame((string) self::LEFT, $this->written($home, 'status'));
        $this->assertSame('', $this->written($home, 'stdout'));
        $this->assertSame('', $this->written($home, 'stderr'));
    }

    public function test_a_refused_start_shows_the_screen_again_and_starts_with_the_next_choice(): void
    {
        $home = $this->runStartScreen('refused');

        $this->assertSame('0', $this->written($home, 'status'));
        $this->assertSame('2', $this->written($home, 'posts'));
        $this->assertSame(['first', 'second'], explode("\n", $this->written($home, 'shown-revisions')));
        $this->assertSame(['saw-1', 'saw-2'], explode("\n", $this->written($home, 'posted-revisions')));
        $this->assertSame('new', json_decode($this->written($home, 'stdout'), true)['model']);
    }

    public function test_a_start_whose_answer_got_lost_is_sent_again_with_the_same_code_token_and_name(): void
    {
        $home = $this->registerChat('lost');
        $sent = explode("\n", $this->written($home, 'registrations'));

        $this->assertCount(2, $sent);
        $this->assertSame($sent[0], $sent[1]);
        $this->assertDriverRunsOn($sent[1], $home);
    }

    public function test_other_choices_after_an_answer_got_lost_become_a_chat_of_their_own(): void
    {
        $home = $this->registerChat('changed');
        $sent = explode("\n", $this->written($home, 'registrations'));

        $this->assertCount(3, $sent);
        $this->assertSame($sent[0], $sent[1]);
        $this->assertNotSame($sent[1], $sent[2]);
        $this->assertDriverRunsOn($sent[2], $home);
    }

    /**
     * Registers a chat by the fixture's step and gives the home folder it wrote its files in.
     */
    private function registerChat(string $step): string
    {
        $this->docker = RecordedDocker::missing();

        $run = $this->docker->run(dirname(__DIR__, 4).'/tests/Fixtures/TerminalMenu/register-chat.sh', [
            'RELEASE' => dirname(__DIR__, 4),
            'STEP' => $step,
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        return $this->docker->home;
    }

    /**
     * Asserts that the driver started in the run of this registration, with the token the journal knows of it.
     */
    private function assertDriverRunsOn(string $registration, string $home): void
    {
        [$start, $digest] = explode(' ', $registration);

        $this->assertSame("run{$start}", $this->written($home, 'session'));
        $this->assertSame($digest, $this->written($home, 'token-digest'));
    }

    public function test_a_start_the_journal_cannot_be_reached_for_shows_the_offline_screen_and_starts_nothing(): void
    {
        $home = $this->runStartScreen('unreachable');

        $this->assertSame('journal-offline', $this->written($home, 'second-screen'));
        $this->assertStringStartsWith(self::APP_NAME, $this->written($home, 'second-title'));
        $this->assertSame('1', $this->written($home, 'posts'));
        $this->assertSame('', $this->written($home, 'stdout'));
        $this->assertSame((string) self::LEFT, $this->written($home, 'status'));
    }

    public function test_a_transfer_the_journal_cannot_be_reached_for_offers_to_try_again(): void
    {
        $home = $this->runStartScreen('unreached_transfer');

        $this->assertSame('', $this->written($home, 'stderr'));
        $this->assertSame(['journal-offline', 'journal-offline'], explode("\n", $this->written($home, 'screens')));
        $this->assertSame('1', $this->written($home, 'status'));
    }

    public function test_a_journal_that_answers_lets_a_continued_start_go_on_quietly(): void
    {
        $home = $this->runStartScreen('reachable');

        $this->assertSame('0', $this->written($home, 'status'));
        $this->assertSame('', $this->written($home, 'stderr'));
    }

    public function test_a_journal_that_cannot_be_reached_without_a_terminal_names_its_address_and_why(): void
    {
        $home = $this->runStartScreen('unreached_plain');
        $stderr = $this->written($home, 'stderr');

        $this->assertSame('1', $this->written($home, 'status'));
        $this->assertStringContainsString('http://127.0.0.1:1', $stderr);
        $this->assertMatchesRegularExpression('/curl\serror\s7\b/', $stderr);
    }

    // ----------[ Past sessions ]----------

    public function test_claude_lists_the_past_sessions_of_the_folder_newest_first_with_their_title_or_else_their_last_prompt(): void
    {
        $home = $this->resumeSession();
        $values = json_decode((string) file_get_contents("{$home}/sessions.json"), true);

        $this->assertSame('project', $values['project']);
        $this->assertSame(['newer', 'older'], array_column($values['sessions'], 'key'));

        $oneLinePrompt = str_replace("\n", ' ', self::SESSION_PROMPT);

        $this->assertSame(self::SESSION_TITLE, $values['sessions'][0]['title']);
        $this->assertSame($oneLinePrompt, $values['sessions'][1]['title']);
    }

    public function test_a_chosen_session_goes_on_in_its_own_chat_and_in_a_new_one_only_when_it_has_none(): void
    {
        $home = $this->runStartScreen('chosen_sessions');

        $this->assertSame([
            'ran: 0 continued=chat of run-ran resumed=',
            'gone: 0 continued= resumed=gone',
            'open: 3 continued= resumed=',
            'plain: 0 continued= resumed=plain',
        ], explode("\n", $this->written($home, 'chosen')));
    }

    public function test_a_session_that_ran_in_a_chat_is_known_by_the_run_that_went_on_the_furthest(): void
    {
        $home = $this->resumeSession();

        $this->assertSame('earlier', $this->written($home, 'run-of-newer'));
        $this->assertSame('', $this->written($home, 'run-of-older'));
    }

    public function test_a_chat_that_carries_on_a_session_finds_it_in_its_chat_folder_and_claude_resumes_it(): void
    {
        $home = $this->resumeSession();
        $arguments = explode("\n", trim((string) file_get_contents("{$home}/args"), "\n"));
        $resumedFolder = $this->written($home, 'resumed-folder');

        $this->assertStringContainsString('"continued"', (string) file_get_contents("{$resumedFolder}/newer.jsonl"));
        $this->assertSame('newer', $arguments[(int) array_search('--resume', $arguments, true) + 1]);
    }

    public function test_the_chat_named_on_the_command_line_goes_on_with_the_session_of_its_last_run(): void
    {
        $home = $this->runStartScreen('named_chat');

        $this->assertSame('0', $this->written($home, 'status'), $this->written($home, 'stderr'));
        $this->assertSame('01chat', $this->written($home, 'continued-chat'));
        $this->assertSame('lastsession', $this->written($home, 'resumed'));
        $this->assertFileExists("{$home}/session.jsonl");
    }

    public function test_what_the_user_chose_in_the_last_run_of_a_chat_stays_chosen_and_starts_no_program(): void
    {
        $settings = File::json($this->runStartScreen('named_chat').'/settings.json');

        $this->assertSame(['light', true], [$settings['theme'], $settings['verbose']]);
        $this->assertSame(600_000, $settings['modelSettings']['opus']['autoCompactWindow']);
        $this->assertTrue($settings['bashEditDiffEnabled'], 'Claude lists the files a shell line changed.');
        $this->assertNotSame([], $settings['hooks']);
        $this->assertSame([], array_intersect(['disableAllHooks', 'apiKeyHelper'], array_keys($settings)));
    }

    // ----------[ Kept flags ]----------

    /**
     * @return array<string, array{string}>
     */
    public static function waysToGoOn(): array
    {
        return [
            'journal chat with its id' => ['chat'],
            'a chat or a session of the start screen' => ['screen'],
            'journal --continue' => ['latest'],
        ];
    }

    #[DataProvider('waysToGoOn')]
    public function test_a_chat_that_goes_on_without_flags_gets_the_ones_it_was_started_with(string $way): void
    {
        $flags = ['--chrome', '--name', "the user's chat", '--add-dir', '/one', '/two words'];

        $home = $this->startChat([['new', 'claude', $flags], [$way, 'claude', []], [$way, 'claude', []]]);

        $this->assertSame($flags, $this->wordsOf($home, 1));
        $this->assertSame($flags, $this->wordsOf($home, 2));
    }

    public function test_codex_goes_on_with_its_flags_too_but_not_with_a_choice_the_chat_remembers_itself(): void
    {
        $kept = ['--search', '-c', 'tui.theme="dark"'];

        $home = $this->startChat([
            ['new', 'codex', [...$kept, '-c', 'model_reasoning_effort="low"', '-s', 'read-only']],
            ['chat', 'codex', []],
        ]);

        $this->assertSame($kept, $this->wordsOf($home, 1));
    }

    public function test_the_flags_of_a_chat_are_kept_on_this_machine_alone(): void
    {
        $home = $this->startChat([['new', 'claude', ['--settings', '/private/key.json']]]);

        $file = "{$home}/server/chats/run0/flags-claude.json";

        $this->assertSame(['--settings', '/private/key.json'], File::json($file));
        $this->assertSame('0600', substr(sprintf('%o', fileperms($file)), -4));
        $this->assertStringNotContainsString('/private/key.json', $this->written($home, 'requests'));
    }

    /**
     * @param  list<string>  $words
     * @param  bool  $isTold
     */
    #[TestWith([['--chrome'], true])]
    #[TestWith([['--brand-new', 'a value'], true])]
    #[TestWith([['--permission-mode', 'plan', '--dangerously-skip-permissions'], false])]
    #[TestWith([['Fix the login'], false])]
    public function test_the_journal_is_told_of_a_start_with_flags_of_the_user(array $words, bool $isTold): void
    {
        $home = $this->startChat([['new', 'claude', $words]]);

        $this->assertSame($isTold, str_contains($this->written($home, 'requests'), '/terminal/sessions/flags'));
    }

    public function test_flags_given_when_a_chat_goes_on_take_the_place_of_the_kept_ones(): void
    {
        $home = $this->startChat([
            ['new', 'claude', ['--chrome']],
            ['chat', 'claude', ['--verbose']],
            ['chat', 'claude', []],
        ]);

        $this->assertSame(['--verbose'], $this->wordsOf($home, 1));
        $this->assertSame(['--verbose'], $this->wordsOf($home, 2));
    }

    /**
     * @param  list<string>  $words
     */
    #[TestWith([['--chrome', '--', '--ide']])]
    #[TestWith([['--chrome', 'Fix the login']])]
    #[TestWith([['--chrome', '--permission-mode', 'plan']])]
    #[TestWith([['--chrome', '--brand-new', 'Fix the login']])]
    #[TestWith([['--chrome', '--model', 'opus', '--effort=max', '--dangerously-skip-permissions']])]
    public function test_only_flags_with_their_values_are_kept(array $words): void
    {
        $home = $this->startChat([['new', 'claude', $words], ['chat', 'claude', []]]);

        $this->assertSame(['--chrome'], $this->wordsOf($home, 1));
    }

    public function test_a_message_given_when_a_chat_goes_on_reaches_the_driver_beside_the_kept_flags(): void
    {
        $home = $this->startChat([
            ['new', 'claude', ['--chrome']],
            ['chat', 'claude', ['Go on']],
            ['chat', 'claude', ['--', 'Go on']],
        ]);

        $this->assertSame(['Go on', '--chrome'], $this->wordsOf($home, 1));
        $this->assertSame(['--chrome', '--', 'Go on'], $this->wordsOf($home, 2));
    }

    public function test_the_flags_of_one_driver_wait_for_its_return_while_another_runs_the_chat(): void
    {
        $home = $this->startChat([
            ['new', 'claude', ['--chrome']],
            ['chat', 'codex', ['--search']],
            ['chat', 'claude', []],
            ['chat', 'codex', []],
        ]);

        $this->assertNotContains('--chrome', $this->wordsOf($home, 1));
        $this->assertSame(['--chrome'], $this->wordsOf($home, 2));
        $this->assertSame(['--search'], $this->wordsOf($home, 3));
    }

    public function test_the_terminal_names_the_kept_flags_it_uses_and_no_value_of_them(): void
    {
        $home = $this->startChat([
            ['new', 'claude', ['--chrome', '--settings=/private/key.json']],
            ['chat', 'claude', []],
        ]);

        $line = __('terminals.terminal_texts.launcher.kept_flags', ['flags' => '--chrome --settings']);

        $this->assertStringNotContainsString($line, $this->written($home, 'stderr-0'));
        $this->assertStringContainsString($line, $this->written($home, 'stderr-1'));
        $this->assertStringNotContainsString('/private/key.json', $this->written($home, 'stderr-1'));
    }

    // ----------[ Runs ]----------

    /**
     * Starts the driver of one chat a few times after each other and gives the home folder the fixture wrote its files
     * in.
     *
     * @param  list<array{string, string, list<string>}>  $runs  the way it starts, its driver and the words typed
     * @return string
     */
    private function startChat(array $runs): string
    {
        $this->docker = RecordedDocker::missing();

        $run = $this->docker->run(dirname(__DIR__, 4).'/tests/Fixtures/TerminalMenu/kept-flags.sh', [
            'RELEASE' => dirname(__DIR__, 4),
            'RUNS' => json_encode(array_map($this->startAsFields(...), $runs), JSON_THROW_ON_ERROR),
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        return $this->docker->home;
    }

    /**
     * One start as the fixture reads it.
     *
     * @param  array{string, string, list<string>}  $start
     * @return array{way: string, driver: string, words: list<string>}
     */
    private function startAsFields(array $start): array
    {
        [$way, $driver, $words] = $start;

        return [
            'way' => $way,
            'driver' => $driver,
            'words' => $words,
        ];
    }

    /**
     * The words of the user the driver got at that start, which stand behind those of the journal.
     *
     * @param  string  $home
     * @param  int  $run
     * @return list<string>
     */
    private function wordsOf(string $home, int $run): array
    {
        $words = File::json("{$home}/words-{$run}.json");
        $ownWords = ['sonnet', __('terminals.terminal_texts.launcher.chat_instructions')];
        $last = max(array_keys(array_intersect($words, $ownWords)));

        return array_slice($words, $last + 1);
    }

    /**
     * Starts the driver in a project with skills and gives the home the run used.
     *
     * @param  string  $driver
     * @return string
     */
    private function startIn(string $driver): string
    {
        $this->docker = RecordedDocker::missing();

        $this->docker->run(dirname(__DIR__, 4).'/tests/Fixtures/TerminalMenu/chat-folder.sh', [
            'RELEASE' => dirname(__DIR__, 4),
            'DRIVER' => $driver,
        ]);

        return $this->docker->home;
    }

    /**
     * The arguments the driver got, one each, when started with the start screen's flag to skip permission questions
     * and the flag of an agent that is kept from the web.
     *
     * @param  string  $driver
     * @param  string  $skipFlag
     * @param  string  $webFlag
     * @param  string  $compactWindow
     * @param  string  $lastChoice
     * @param  string  $otherModels
     * @return list<string>
     */
    private function argumentsOf(
        string $driver,
        string $skipFlag,
        string $webFlag = '',
        string $compactWindow = '',
        string $lastChoice = '',
        string $otherModels = '',
    ): array {
        $this->docker = RecordedDocker::missing();

        $this->docker->run(dirname(__DIR__, 4).'/tests/Fixtures/TerminalMenu/driver-flags.sh', [
            'RELEASE' => dirname(__DIR__, 4),
            'DRIVER' => $driver,
            'SKIP_FLAG' => $skipFlag,
            'WEB_FLAG' => $webFlag,
            'COMPACT_WINDOW' => $compactWindow,
            'LAST_CHOICE' => $lastChoice,
            'START_OTHER_MODELS' => $otherModels,
        ]);

        return explode("\n", trim((string) file_get_contents("{$this->docker->home}/args"), "\n"));
    }

    /**
     * Runs the past sessions fixture and gives the home folder it wrote its files in.
     */
    private function resumeSession(): string
    {
        $this->docker = RecordedDocker::missing();

        $run = $this->docker->run(dirname(__DIR__, 4).'/tests/Fixtures/TerminalMenu/resume-session.sh', [
            'RELEASE' => dirname(__DIR__, 4),
            'TITLE' => self::SESSION_TITLE,
            'PROMPT' => self::SESSION_PROMPT,
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        return $this->docker->home;
    }

    /**
     * Runs the name and copy fixture and gives the home folder it wrote its files in.
     */
    private function runNameAndCopy(): string
    {
        $this->docker = RecordedDocker::missing();

        $this->docker->addExecutable('git', self::GIT_EXECUTABLE);

        $run = $this->docker->run(dirname(__DIR__, 4).'/tests/Fixtures/TerminalMenu/start-name-and-copy.sh', [
            'RELEASE' => dirname(__DIR__, 4),
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        return $this->docker->home;
    }

    /**
     * Runs the start screen fixture's step and gives the home folder it wrote its files in.
     */
    private function runStartScreen(string $step): string
    {
        $this->docker = RecordedDocker::missing();

        $run = $this->docker->run(dirname(__DIR__, 4).'/tests/Fixtures/TerminalMenu/start-screen-flow.sh', [
            'RELEASE' => dirname(__DIR__, 4),
            'STEP' => $step,
        ]);

        $this->assertSame(0, $run->exitCode, $run->errorOutput);

        return $this->docker->home;
    }

    /**
     * What the fixture wrote in the file, without its last line break.
     */
    private function written(string $home, string $name): string
    {
        return trim((string) file_get_contents("{$home}/{$name}"));
    }
}
