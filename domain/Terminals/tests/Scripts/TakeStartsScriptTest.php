<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Domain\Terminals\Tests\Support\BundlesWaiter;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Terminals/resources/terminal/take-starts.sh')]
final class TakeStartsScriptTest extends EngineTestCase
{
    use BundlesWaiter;

    private const string ORIGIN = 'http://journal.test';

    private const string PREVIOUS = '01previousrun';

    private const array FILES = [
        'take-starts.sh' => 'domain/Terminals/resources/terminal/take-starts.sh',
        'lib/signed-request.sh' => 'resources/terminal/lib/signed-request.sh',
        'lib/texts.sh' => 'resources/terminal/lib/texts.sh',
        'texts.tsv' => 'resources/terminal/texts.tsv',
        'lib/digest.sh' => 'domain/Terminals/resources/terminal/lib/digest.sh',
        'lib/linked-folders.sh' => 'domain/Projects/resources/terminal/lib/linked-folders.sh',
        'lib/machine-mark.sh' => 'domain/Terminals/resources/terminal/lib/machine-mark.sh',
        'lib/headless.sh' => 'domain/Terminals/resources/terminal/lib/headless.sh',
        'lib/running-chats.sh' => 'domain/Terminals/resources/terminal/lib/running-chats.sh',
        'lib/login-path.sh' => 'resources/terminal/lib/login-path.sh',
    ];

    private string $root;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/take-starts-'.Str::random(8);

        $this->lay();

        File::put("{$this->root}/requests", '');

        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($this->root));
    }

    public function test_a_waiting_start_runs_in_the_folder_of_its_session_with_a_token_made_here(): void
    {
        $started = $this->takeStarts();

        $this->assertStringContainsString("{$this->root}/project", $started);
        $this->assertMatchesRegularExpression('/"token":"[0-9a-f]{64}"/', $started);
        $this->assertStringContainsString('"skipFlag":"--skip"', File::get("{$this->root}/started"));
    }

    public function test_a_program_of_the_last_run_that_still_lives_is_never_joined(): void
    {
        File::put($this->chat().'/running.json', json_encode(['pid' => getmypid()]));

        $this->assertSame('', $this->takeStarts());
        $this->assertStringNotContainsString('/terminal/starts/', File::get("{$this->root}/requests"));
    }

    public function test_a_machine_without_the_session_takes_nothing(): void
    {
        File::deleteDirectory($this->chat());

        $this->assertSame('', $this->takeStarts());
        $this->assertStringNotContainsString('/terminal/starts/', File::get("{$this->root}/requests"));
    }

    public function test_a_project_folder_that_is_gone_ends_the_run_with_the_folder(): void
    {
        File::put($this->chat().'/folder', "{$this->root}/nowhere\n");

        $this->assertSame('', $this->takeStarts());
        $this->assertStringContainsString('/terminal/sessions/end', File::get("{$this->root}/requests"));
        $this->assertStringContainsString("{$this->root}/nowhere", File::get("{$this->root}/requests"));
    }

    public function test_the_folder_service_starts_agents_only_in_folders_its_user_allowed(): void
    {
        $this->assertSame('', $this->takeStarts(expectsStart: false, allowed: "{$this->root}/elsewhere"));
        $this->assertFileDoesNotExist("{$this->root}/started");
        $this->assertNotSame('', $this->takeStarts(allowed: "{$this->root}/project"));
    }

    public function test_each_journal_is_told_a_mark_of_its_own_and_never_the_secret(): void
    {
        $this->takeStarts();

        $secret = File::get("{$this->root}/data/journal/machine-mark");

        $mark = substr(hash('sha256', "{$secret} journal.test"), 0, 32);

        $this->assertStringContainsString("Journal-Machine-Mark: {$mark}", File::get("{$this->root}/headers"));
        $this->assertStringContainsString('Journal-Start-Level: 2', File::get("{$this->root}/headers"));
        $this->assertStringNotContainsString($secret, File::get("{$this->root}/headers"));
    }

    public function test_the_linux_machine_start_includes_the_start_of_program_one(): void
    {
        $proc = "{$this->root}/proc";

        File::ensureDirectoryExists("{$proc}/sys/kernel/random");
        File::ensureDirectoryExists("{$proc}/1");

        File::put("{$proc}/sys/kernel/random/boot_id", "boot-identity\n");
        File::put("{$proc}/1/stat", '1 (program one) '.implode(' ', array_fill(0, 19, '0'))." 12345\n");

        $script = '. "$1"; print_machine_start "$2"';
        $result = Process::run(['sh', '-c', $script, 'sh', base_path(self::FILES['lib/machine-mark.sh']), $proc]);

        $this->assertSame('boot-identity-12345', trim($result->output()));
    }

    public function test_the_mac_machine_start_is_the_boot_session(): void
    {
        $script = '. "$1"; sysctl() { printf "%s\\n" boot-session; }; print_machine_start "$2"';

        $result = Process::run([
            'sh',
            '-c',
            $script,
            'sh',
            base_path(self::FILES['lib/machine-mark.sh']),
            "{$this->root}/missing",
        ]);

        $this->assertSame('boot-session', trim($result->output()));
    }

    public function test_the_token_of_the_run_stands_in_no_command_line(): void
    {
        $jq = trim(Process::run(['sh', '-c', 'command -v jq'])->output());

        File::put("{$this->root}/bin/jq", "#!/bin/sh\nprintf '%s\\n' \"\$*\" >> '{$this->root}/jq-words'\nexec {$jq} \"\$@\"\n");

        chmod("{$this->root}/bin/jq", 0755);

        preg_match('/"token":"([0-9a-f]{64})"/', $this->takeStarts(), $token);

        $this->assertStringNotContainsString($token[1], File::get("{$this->root}/jq-words"));
    }

    public function test_a_number_used_again_is_no_program_of_the_last_run_and_a_turn_that_outlives_it_is(): void
    {
        File::put($this->chat().'/running.json', json_encode([
            'pid' => getmypid(),
            'born' => 'Thu Jan  1 00:00:00 1970',
        ]));

        $this->assertNotSame('', $this->takeStarts());

        $group = trim(Process::run(['ps', '-o', 'pgid=', '-p', (string) getmypid()])->output());

        File::put($this->chat().'/turn-group', $group."\n");

        $this->assertSame('', $this->takeStarts(expectsStart: false));
    }

    public function test_a_chat_of_another_folder_of_the_same_journal_is_not_started_with_this_folders_key(): void
    {
        $other = "{$this->root}/other/.journal/localhost";

        File::ensureDirectoryExists("{$other}/chats");
        File::moveDirectory($this->chat(), "{$other}/chats/".self::PREVIOUS);
        File::append("{$this->root}/data/journal/linked-folders", "{$this->root}/other\tlocalhost\t".self::ORIGIN."\n");

        $this->assertSame('', $this->takeStarts(expectsStart: false));
        $this->assertStringNotContainsString('/terminal/starts/', File::get("{$this->root}/requests"));
    }

    public function test_a_turn_group_number_used_again_holds_up_no_start(): void
    {
        $group = trim(Process::run(['ps', '-o', 'pgid=', '-p', (string) getmypid()])->output());

        File::put($this->chat().'/turn-group', "{$group} Thu Jan  1 00:00:00 1970\n");

        $this->assertNotSame('', $this->takeStarts());
    }

    public function test_flags_that_may_narrow_end_the_run_as_it_needs_its_terminal(): void
    {
        File::put($this->chat().'/flags-codex.json', '["--sandbox","read-only"]');

        $this->assertSame('', $this->takeStarts(expectsStart: false));
        $this->assertFileDoesNotExist("{$this->root}/started");
        $this->assertStringContainsString('/terminal/sessions/end', File::get("{$this->root}/requests"));
    }

    public function test_a_flag_that_only_skips_the_questions_does_not_hold_the_start_back(): void
    {
        File::put($this->chat().'/flags-claude.json', '["--dangerously-skip-permissions"]');

        $this->assertStringContainsString('"skipFlag":"--skip"', $this->takeStarts());
    }

    public function test_a_folder_outside_the_linked_one_ends_the_run_and_a_git_worktree_of_it_does_not(): void
    {
        $git = ['git', '-C', "{$this->root}/project", '-c', 'user.name=Ada', '-c', 'user.email=ada@example.com'];

        Process::run([...$git, 'init', '--quiet'])->throw();
        Process::run([...$git, 'commit', '--quiet', '--allow-empty', '--message', 'First'])->throw();
        Process::run([...$git, 'worktree', 'add', '--quiet', "{$this->root}/copy"])->throw();

        File::ensureDirectoryExists("{$this->root}/private");

        File::put($this->chat().'/folder', "{$this->root}/private\n");

        $this->assertSame('', $this->takeStarts(expectsStart: false));
        $this->assertFileDoesNotExist("{$this->root}/started");
        $this->assertStringContainsString('/terminal/sessions/end', File::get("{$this->root}/requests"));

        File::put($this->chat().'/folder', "{$this->root}/copy\n");

        $this->assertNotSame('', $this->takeStarts());
    }

    public function test_a_link_in_the_project_that_leads_out_of_it_ends_the_run(): void
    {
        File::ensureDirectoryExists("{$this->root}/private");

        symlink("{$this->root}/private", "{$this->root}/project/inside");

        File::put($this->chat().'/folder', "{$this->root}/project/inside\n");

        $this->assertSame('', $this->takeStarts(expectsStart: false));
    }

    public function test_a_rule_its_user_gave_the_terminal_ends_the_run_as_it_needs_its_terminal(): void
    {
        File::put($this->chat().'/settings.json', '{"theme":"dark"}');

        $this->assertNotSame('', $this->takeStarts());

        File::put($this->chat().'/settings.json', '{"permissions":{"deny":["Bash(git push:*)"]}}');

        $this->assertSame('', $this->takeStarts(expectsStart: false));
    }

    public function test_the_agent_gets_nothing_of_the_terminal_it_is_started_from(): void
    {
        $this->takeStarts();

        $this->assertFileDoesNotExist("{$this->root}/unexpected-variable");
        $this->assertFileExists("{$this->root}/has-home");
    }

    public function test_the_login_path_reaches_the_agent_and_its_process_and_is_reused(): void
    {
        $programs = "{$this->root}/my programs";
        $runner = dirname($this->waiterIn($this->root, 'codex')).'/run-process.sh';
        $project = realpath("{$this->root}/project");
        File::ensureDirectoryExists($programs);
        File::ensureDirectoryExists("{$this->root}/data/journal/bin");
        File::move("{$this->root}/bin/curl", "{$this->root}/data/journal/bin/curl");
        File::put("{$programs}/login-program", "#!/bin/sh\nprintf '%s\\n' found\n");
        chmod("{$programs}/login-program", 0755);
        File::put("{$this->root}/home/.profile", <<<SH
            printf 'Welcome\\n'
            export LOGIN_ONLY_KEY=private
            export PATH='relative::{$programs}:{$programs}:/usr/sbin:/bin'
            SH);
        File::put("{$this->root}/launcher-step", <<<SH
            login-program > '{$this->root}/agent-output'
            printf 'process-key\\n' | sh '$runner' 'https://journal.test' '$project' \
                test-process 'login-program' '$project' false true
            SH);

        $this->assertNotSame('', $this->takeStarts(fromService: true));
        $this->assertSame("found\n", File::get("{$this->root}/agent-output"));
        $this->assertSame("found\n", File::get("{$project}/processes/test-process.log"));
        $this->assertSame("{$programs}:/bin\n", File::get("{$this->root}/data/journal/login-path"));
        $this->assertSame(0600, fileperms("{$this->root}/data/journal/login-path") & 0777);
        $path = trim(File::get("{$this->root}/path"));
        $this->assertStringStartsWith("{$this->root}/data/journal/bin:{$programs}:", $path);
        $this->assertStringEndsWith(':/usr/sbin:/sbin', $path);
        $this->assertFileDoesNotExist("{$this->root}/unexpected-variable");

        File::delete("{$this->root}/launcher-step");
        $this->assertNotSame('', $this->takeStarts(fromService: true));
        $this->assertSame("probe\n", File::get("{$this->root}/login-reads"));

        File::delete("{$this->root}/data/journal/login-path");
        $this->assertNotSame('', $this->takeStarts(fromService: true));
        $this->assertSame("probe\nprobe\n", File::get("{$this->root}/login-reads"));
    }

    #[TestWith(["printf 'Welcome\\n'; exit 1"])]
    #[TestWith(['trap "" TERM; sleep 60'])]
    public function test_a_login_shell_that_fails_or_hangs_leaves_the_fallback_path(string $profile): void
    {
        File::put("{$this->root}/home/.profile", $profile);

        $this->assertNotSame('', $this->takeStarts(fromService: true));
        $this->assertSame("\n", File::get("{$this->root}/data/journal/login-path"));
        $this->assertStringContainsString("{$this->root}/bin:/usr/bin:/bin", File::get("{$this->root}/path"));

        $this->assertNotSame('', $this->takeStarts(fromService: true));
        $this->assertSame("probe\n", File::get("{$this->root}/login-reads"));
    }

    public function test_a_lookup_without_a_start_for_this_machine_never_asks_the_login_shell(): void
    {
        File::deleteDirectory($this->chat());

        $this->assertSame('', $this->takeStarts(fromService: true));
        $this->assertFileDoesNotExist("{$this->root}/login-reads");
        $this->assertFileDoesNotExist("{$this->root}/data/journal/login-path");
    }

    #[TestWith(['zsh', '.zshrc', '-lic'])]
    #[TestWith(['bash', '.bashrc', '-lic'])]
    #[TestWith(['dash', '.profile', '-ic'])]
    public function test_the_login_probe_uses_the_shells_startup_file(string $shell, string $config, string $flag): void
    {
        $directory = "{$this->root}/user-bin";
        $configure = $flag === '-lic' ? ". \"\$HOME/{$config}\"" : '';
        $run = match ($shell) {
            'bash' => 'exec /bin/bash --noprofile --rcfile "$HOME/.bashrc" -ic "$2"',
            'dash' => 'ENV=/dev/null exec /bin/dash "$@"',
            'zsh' => 'ZDOTDIR="$HOME" exec /bin/zsh -d "$@"',
        };
        File::ensureDirectoryExists($directory);
        File::put("{$directory}/login-program", "#!/bin/sh\nprintf '%s\\n' found\n");
        chmod("{$directory}/login-program", 0755);
        File::put("{$this->root}/launcher-step", "login-program > '{$this->root}/agent-output'\n");
        File::put("{$this->root}/home/{$config}", "export PATH='{$directory}':\"\$PATH\"\n");
        File::put("{$this->root}/{$shell}", <<<SH
            #!/bin/sh
            [ "\$1" = '$flag' ] || exit 2
            [ ! -x '/bin/$shell' ] || $run
            $configure
            exec /bin/sh -c "\$2"
            SH);
        chmod("{$this->root}/{$shell}", 0755);

        $this->assertNotSame('', $this->takeStarts(fromService: true, shell: $shell));
        $this->assertSame("found\n", File::get("{$this->root}/agent-output"));
    }

    public function test_a_start_requested_by_an_older_worker_goes_through_the_new_service(): void
    {
        $request = "{$this->root}/starts-requested";
        Process::env([
            'JOURNAL_STARTS_REQUEST' => $request,
            'XDG_DATA_HOME' => "{$this->root}/data",
        ])->run(['sh', "{$this->root}/client/take-starts.sh"])->throw();

        $this->assertFileExists($request);
        $this->assertSame(0, $this->asked());
        $this->assertNotSame('', $this->takeStarts(fromService: true));
        $this->assertSame("probe\n", File::get("{$this->root}/login-reads"));
    }

    public function test_a_start_asked_since_the_last_look_is_taken_at_once_and_the_same_one_is_not_asked_again(): void
    {
        $this->ask('1');

        $this->assertSame(1, $this->asked());

        $this->ask('1');

        $this->assertSame(1, $this->asked());

        $this->ask('2');

        $this->assertSame(2, $this->asked());
    }

    public function test_a_chat_that_goes_on_headless_keeps_its_launcher_after_a_turn(): void
    {
        $this->takeStarts();

        $this->assertFileExists("{$this->root}/keeps-run");
    }

    public function test_a_take_without_an_answer_leaves_one_line_in_the_log_and_no_key(): void
    {
        File::put("{$this->root}/lost", '');

        $this->assertSame('', $this->takeStarts(expectsStart: false));

        $log = File::get("{$this->root}/project/.journal/localhost/subagents.log");

        $this->assertSame(1, substr_count($log, "\n"));
        $this->assertStringNotContainsString(str_repeat('a', 64), $log);
    }

    /**
     * Runs the script as the waiter does, with the number of the newest asked start.
     */
    private function ask(string $noted): void
    {
        Process::env([
            'XDG_DATA_HOME' => "{$this->root}/data",
            'PATH' => "{$this->root}/bin:/usr/bin:/bin",
        ])
            ->run(['sh', "{$this->root}/client/take-starts.sh", $noted])
            ->throw();
    }

    /**
     * How often the journal was asked which starts wait.
     */
    private function asked(): int
    {
        return preg_match_all('#/terminal/starts$#m', File::get("{$this->root}/requests"));
    }

    /**
     * A linked folder with the chat of the last run, the client files, a launcher and a journal that answers for curl.
     */
    private function lay(): void
    {
        foreach (self::FILES as $to => $from) {
            File::ensureDirectoryExists(dirname("{$this->root}/client/{$to}"));

            File::copy(base_path($from), "{$this->root}/client/{$to}");
        }

        $server = "{$this->root}/project/.journal/localhost";

        File::ensureDirectoryExists($this->chat());

        File::put("{$server}/origin", self::ORIGIN."\n");
        File::put("{$server}/key", str_repeat('a', 64));
        File::put($this->chat().'/folder', "{$this->root}/project\n");

        File::ensureDirectoryExists("{$this->root}/data/journal");

        File::put(
            "{$this->root}/data/journal/linked-folders",
            "{$this->root}/project\tlocalhost\t".self::ORIGIN."\n",
        );

        File::ensureDirectoryExists("{$this->root}/home");
        File::put("{$this->root}/home/.profile", '');
        File::put("{$this->root}/login-shell", <<<'SH'
            #!/bin/sh
            [ "$1" = -lic ] || exit 1
            printf 'probe\n' >> "$HOME/../login-reads"
            . "$HOME/.profile"
            exec /bin/sh -c "$2"
            SH);
        chmod("{$this->root}/login-shell", 0755);

        File::put("{$this->root}/client/launcher.sh", <<<SH
            printf '%s\\n' "\$PATH" > '{$this->root}/path'
            [ "\$HOME" != '{$this->root}/home' ] || : > '{$this->root}/has-home'
            [ "\${JOURNAL_KEEPS_RUN:-}" != yes ] || : > '{$this->root}/keeps-run'
            if [ -n "\${CLOUD_KEY:-}\${LOGIN_ONLY_KEY:-}\${JOURNAL_LOGIN_PATH_FILE:-}" ]; then
                : > '{$this->root}/unexpected-variable'
            fi
            [ ! -f '{$this->root}/launcher-step' ] || . '{$this->root}/launcher-step'
            { printf '%s\\n' "\$JOURNAL_PROJECT_ROOT"; cat; } > '{$this->root}/started.new'
            mv '{$this->root}/started.new' '{$this->root}/started'
            SH);

        $previous = self::PREVIOUS;

        File::ensureDirectoryExists("{$this->root}/bin");

        File::put("{$this->root}/bin/curl", <<<SH
            #!/bin/sh
            cat >> '{$this->root}/headers'
            printf '%s\\n' "\$*" >> '{$this->root}/requests'
            case "\$*" in
                */terminal/starts/*) [ -f '{$this->root}/lost' ] && printf '\\n500' && exit 22
                    printf '{"session":"s","skipFlag":"--skip","token":""}\\n200' ;;
                */terminal/starts) printf '{"starts":[{"chat":"c1","previousRun":"{$previous}","version":1}]}' ;;
                */shell-segments/*) printf 204 ;;
            esac
            SH);

        chmod("{$this->root}/bin/curl", 0755);
    }

    /**
     * Runs the script and gives what the launcher got, waiting until it wrote it; nothing when none was started.
     */
    private function takeStarts(
        bool $expectsStart = true,
        string|null $allowed = null,
        bool $fromService = false,
        string $shell = 'login-shell',
    ): string {
        File::delete(["{$this->root}/started", "{$this->root}/data/journal/starts-asked"]);
        File::put("{$this->root}/requests", '');

        File::delete("{$this->root}/data/journal/starts-asked-allowed");

        Process::env([
            ...($allowed === null ? [] : ['JOURNAL_STARTS_FOLDERS' => $allowed]),
            ...($fromService ? ['JOURNAL_LOGIN_PATH_FILE' => "{$this->root}/data/journal/login-path"] : []),
            'XDG_DATA_HOME' => "{$this->root}/data",
            'HOME' => "{$this->root}/home",
            'SHELL' => "{$this->root}/{$shell}",
            'PATH' => "{$this->root}/bin:/usr/bin:/bin",
            'CLOUD_KEY' => 'OF_ANOTHER_TERMINAL',
        ])
            ->run(['sh', "{$this->root}/client/take-starts.sh"])
            ->throw();

        if (! $expectsStart || ! str_contains(File::get("{$this->root}/requests"), '/terminal/starts/')) {
            return '';
        }

        // The launcher runs apart from the script, so its file may come a moment later.
        Process::run([
            'sh',
            '-c',
            'i=0; while [ ! -f "$0" ] && [ $i -lt 20 ]; do sleep 0.1; i=$((i + 1)); done',
            "{$this->root}/started",
        ]);

        if (File::exists("{$this->root}/started")) {
            return File::get("{$this->root}/started");
        }

        return '';
    }

    /**
     * @return string
     */
    private function chat(): string
    {
        return "{$this->root}/project/.journal/localhost/chats/".self::PREVIOUS;
    }
}
