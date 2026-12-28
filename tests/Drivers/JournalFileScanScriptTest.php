<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Process\InvokedProcess;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * Runs the script that finds the files a tool changed on a repository of its own. A stand-in for curl keeps what would
 * be sent, or gives the status in the file "refuse" while that is there; one for sleep waits for nothing.
 */
#[CoversNothing]
#[TestSubject('app/Drivers/resources/journal-file-scan.sh')]
final class JournalFileScanScriptTest extends EngineTestCase
{
    private const string CURL = <<<'SH'
        #!/bin/sh
        cat > /dev/null
        if [ -e "$REFUSE" ]; then cat "$REFUSE"; exit 0; fi
        while [ $# -gt 0 ]; do
            case "$1" in --data-binary) cat "${2#@}" >> "$SENT" ;; esac
            shift
        done
        if [ -e "$MEANWHILE" ]; then mv "$MEANWHILE" "$MEANWHILE.sh"; sh "$MEANWHILE.sh" > /dev/null; fi
        printf 204
        SH;

    private string $home;

    private string $project;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->home = sys_get_temp_dir().'/file-scan-'.Str::random(8);
        $this->project = "{$this->home}/project";

        foreach (['bin', 'server', 'project'] as $folder) {
            File::ensureDirectoryExists("{$this->home}/{$folder}");
        }

        File::put("{$this->home}/bin/curl", self::CURL);
        File::chmod("{$this->home}/bin/curl", 0755);
        File::put("{$this->home}/bin/sleep", "#!/bin/sh\n");
        File::chmod("{$this->home}/bin/sleep", 0755);
        File::put("{$this->home}/server/origin", "http://journal.test\n");
        File::put("{$this->project}/kept.txt", "one\ntwo\n");
        File::put("{$this->project}/old.txt", "old\n");
        File::put("{$this->project}/.gitignore", "*.log\nwork\n");

        $this->git('init -q .');
        $this->git('add -A');
        $this->git('commit -qm first');
        $this->git('worktree add -q work -b other');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        File::deleteDirectory($this->home);

        parent::tearDown();
    }

    public function test_what_a_command_changed_made_and_deleted_is_reported_with_both_texts_and_nothing_else(): void
    {
        $this->startCommand('call-1');

        File::append("{$this->project}/kept.txt", "three\n");
        File::put("{$this->project}/a new one.txt", "new\n");
        File::put("{$this->project}/.hidden", "seen\n");
        File::put("{$this->project}/noise.log", "noise\n");
        File::delete("{$this->project}/old.txt");

        $this->endCommand('call-1');

        $this->assertSame([[
            'folder' => (string) realpath($this->project),
            'files' => [
                ['path' => '.hidden', 'type' => 'create', 'before' => '', 'after' => "seen\n"],
                ['path' => 'a new one.txt', 'type' => 'create', 'before' => '', 'after' => "new\n"],
                ['path' => 'kept.txt', 'type' => 'update', 'before' => "one\ntwo\n", 'after' => "one\ntwo\nthree\n"],
                ['path' => 'old.txt', 'type' => 'delete', 'before' => "old\n", 'after' => ''],
            ],
            'call' => 'call-1',
        ]], $this->sent());
        $this->assertSame([], File::glob("{$this->home}/server/file-scan/{call-*,ended-*,outbox-*/*}", GLOB_BRACE));
    }

    public function test_no_program_the_settings_of_the_folder_name_is_started(): void
    {
        $ran = "{$this->home}/ran";

        File::put("{$this->project}/.gitattributes", "* filter=x diff=x\n");

        foreach (['core.fsmonitor', 'filter.x.clean', 'diff.x.textconv'] as $name) {
            $this->git("config {$name} 'touch {$ran}; cat #'");
        }

        $this->startCommand('call-1');
        File::append("{$this->project}/kept.txt", "three\n");
        $this->endCommand('call-1');

        $this->assertFileDoesNotExist($ran);
        $this->assertSame(['kept.txt'], $this->sentPaths());
    }

    public function test_a_worktree_the_line_names_is_looked_at_and_a_command_that_changed_nothing_reports_nothing(): void
    {
        $this->startCommand('call-1', 'cd work && sed -i s/one/ONE/ kept.txt');
        File::put("{$this->project}/work/kept.txt", "ONE\ntwo\n");
        $this->endCommand('call-1');

        $this->startCommand('call-2', 'ls');
        $this->endCommand('call-2');

        $this->assertCount(1, $this->sent());
        $this->assertSame(['work/kept.txt'], $this->sentPaths());
    }

    public function test_two_commands_at_once_report_a_change_once(): void
    {
        $this->startCommand('call-1');
        $this->startCommand('call-2');
        File::append("{$this->project}/kept.txt", "three\n");
        $this->endCommand('call-1');
        $this->endCommand('call-2');

        $this->assertSame(['kept.txt'], $this->sentPaths());
    }

    public function test_what_changed_while_another_command_runs_stays_to_be_found_for_that_one(): void
    {
        $this->startCommand('call-1');
        File::append("{$this->project}/kept.txt", "three\n");
        $this->startCommand('call-2');
        $this->endCommand('call-2');

        $this->assertSame([], $this->sent());

        $this->endCommand('call-1');

        $this->assertSame(['kept.txt'], $this->sentPaths());
    }

    public function test_what_somebody_else_changed_between_two_commands_is_not_of_the_second(): void
    {
        File::ensureDirectoryExists("{$this->project}/docs");
        File::put("{$this->project}/docs/gone.txt", "gone\n");

        $this->startCommand('call-1');
        $this->endCommand('call-1');

        File::put("{$this->project}/mine.txt", "mine\n");
        File::append("{$this->project}/kept.txt", "mine\n");
        File::delete("{$this->project}/docs/gone.txt");

        $this->startCommand('call-2');
        File::ensureDirectoryExists("{$this->project}/made");
        File::put("{$this->project}/made/new.txt", "new\n");
        $this->endCommand('call-2');

        $this->assertSame(['made/new.txt'], $this->sentPaths());
    }

    public function test_what_a_user_changed_in_a_file_before_a_command_is_not_of_that_command(): void
    {
        $this->startCommand('call-1');
        $this->endCommand('call-1');

        File::append("{$this->project}/kept.txt", "by the user\n");
        File::delete("{$this->project}/old.txt");

        $this->startCommand('call-2');
        File::append("{$this->project}/kept.txt", "by the agent\n");
        $this->endCommand('call-2');

        $this->assertSame(
            ["one\ntwo\nby the user\n" => "one\ntwo\nby the user\nby the agent\n"],
            $this->sentTexts(),
        );
    }

    public function test_a_file_the_project_came_to_ignore_is_not_reported_as_gone(): void
    {
        File::put("{$this->project}/.env", "KEY=secret\n");

        $this->startCommand('call-1');
        File::append("{$this->project}/.gitignore", ".env*\n");
        File::move("{$this->project}/.env", "{$this->project}/.env.local");
        $this->endCommand('call-1');

        $this->assertSame(['.gitignore'], $this->sentPaths());
    }

    public function test_a_git_that_hangs_ends_the_look_and_not_the_ones_after_it(): void
    {
        File::put("{$this->home}/bin/timeout", "#!/bin/sh\nshift\nexec /usr/bin/timeout 0.5 \"$@\"\n");
        File::chmod("{$this->home}/bin/timeout", 0755);
        File::ensureDirectoryExists("{$this->project}/sub");

        $this->startCommand('call-1');
        posix_mkfifo("{$this->project}/sub/.gitignore", 0600);
        File::put("{$this->project}/sub/new.txt", "new\n");
        $this->endCommand('call-1');

        $this->assertSame([], $this->sent());

        $this->startCommand('call-2');
        File::delete("{$this->project}/sub/.gitignore");
        File::append("{$this->project}/kept.txt", "three\n");
        $this->endCommand('call-2');

        $this->assertContains('kept.txt', $this->sentPaths());
    }

    public function test_a_file_with_an_old_time_and_a_folder_that_is_gone_count_too(): void
    {
        File::ensureDirectoryExists("{$this->project}/gone/deep");
        File::put("{$this->project}/gone/deep/one.txt", "one\n");

        $this->startCommand('call-1');

        File::put("{$this->project}/unpacked.txt", "old\n");
        touch("{$this->project}/unpacked.txt", time() - 86_400);
        File::deleteDirectory("{$this->project}/gone");

        $this->endCommand('call-1');

        $files = $this->sent()[0]['files'];

        $this->assertSame(['gone/deep/one.txt', 'unpacked.txt'], array_column($files, 'path'));
        $this->assertSame(['delete', 'create'], array_column($files, 'type'));
    }

    public function test_an_edit_of_the_agent_itself_is_not_shown_again_with_the_next_command(): void
    {
        $this->scan('renew', $this->project);

        File::append("{$this->project}/kept.txt", "edited\n");
        $this->scan('renew', $this->project);

        $this->startCommand('call-1');
        File::append("{$this->project}/kept.txt", "formatted\n");
        $this->endCommand('call-1');

        $this->assertSame("one\ntwo\nedited\n", $this->sent()[0]['files'][0]['before']);
    }

    public function test_files_changed_before_the_first_look_was_done_are_named_without_their_texts(): void
    {
        $this->keepCall('call-1');
        touch("{$this->home}/server/file-scan/call-call-1", time() - 60);
        $this->scan('before', 'call-1');
        $this->endCommand('call-1');

        $files = $this->sent()[0]['files'];

        $this->assertSame(['.gitignore', 'kept.txt', 'old.txt'], array_column($files, 'path'));
        $this->assertSame(['', '', ''], array_column($files, 'before'));
        $this->assertSame(['', '', ''], array_column($files, 'after'));
    }

    public function test_a_file_that_is_no_text_or_too_large_is_named_without_its_text(): void
    {
        $this->startCommand('call-1');
        File::put("{$this->project}/image.png", "\x89PNG\0\1\2");
        File::put("{$this->project}/large.txt", str_repeat("line\n", 250_000));
        $this->endCommand('call-1');

        $this->assertSame(['image.png', 'large.txt'], $this->sentPaths());
        $this->assertSame(['', ''], array_column($this->sent()[0]['files'], 'after'));
    }

    public function test_the_first_64_files_of_a_command_are_reported_in_two_parts(): void
    {
        $this->startCommand('call-1');

        foreach (range(1, 70) as $number) {
            File::put("{$this->project}/file-{$number}.txt", "line {$number}\n");
        }

        $this->endCommand('call-1');

        $this->assertSame([32, 32], array_map(
            static fn (array $report): int => count($report['files']),
            $this->sent(),
        ));
    }

    public function test_many_new_looks_at_a_folder_at_once_wait_as_one_and_run_nothing_meanwhile(): void
    {
        $this->scan('renew', $this->project);

        File::put("{$this->home}/bin/sleep", "#!/bin/sh\necho slept >> '{$this->home}/slept'\n");

        $holder = $this->holdTurn();
        $eight = 'for scan in 1 2 3 4 5 6 7 8; do { sh "$@"; echo ended; } & done; wait';
        $scans = $this->startShell($this->terminal(), ['-c', $eight, 'sh', self::script(), 'renew', $this->project]);

        // All but the one that waits are done, though nobody had a turn yet.
        $scans->waitUntil(static fn (): bool => substr_count($scans->output(), 'ended') === 7);

        $this->assertSame('1', trim(File::get("{$this->home}/server/file-scan/looks")));

        $holder->signal(SIGTERM);

        $this->assertSame(0, $scans->wait()->exitCode());

        $this->assertSame('2', trim(File::get("{$this->home}/server/file-scan/looks")));
        $this->assertFileDoesNotExist("{$this->home}/slept");
    }

    public function test_an_agent_has_one_look_after_its_commands_waiting_which_finds_what_each_of_them_changed(): void
    {
        $this->startCommand('call-1');
        File::append("{$this->project}/kept.txt", "three\n");
        $this->keepCall('call-2');
        $this->keepCall('call-3');

        $looks = "{$this->home}/server/file-scan/looks";
        $before = (int) File::get($looks);
        $holder = $this->holdTurn();
        $scan = 'sh "$@" & until cat "$JOURNAL_SERVER_FOLDER"/file-scan/wait-after-*/call; do :; done 2> /dev/null; wait';
        $arguments = ['-c', $scan, 'sh', self::script(), 'after', 'call-2', $this->project];
        $waiting = $this->startShell($this->terminal(), $arguments);

        $waiting->waitUntil(static fn (string $type, string $output): bool => str_contains($output, 'call-2'));

        // These two come back at once, as a look is still to come.
        $this->scan('after', 'call-1', $this->project);
        $this->scan('after', 'call-3', $this->project);

        $this->assertSame($before, (int) File::get($looks));

        $holder->signal(SIGTERM);

        $this->assertSame(0, $waiting->wait()->exitCode());
        $this->assertSame($before + 1, (int) File::get($looks));
        $this->assertSame(['kept.txt'], $this->sentPaths());
        $this->assertSame([], File::glob("{$this->home}/server/file-scan/{call,wait}-*", GLOB_BRACE));
    }

    public function test_the_turn_of_a_scan_that_was_ended_is_free(): void
    {
        $this->holdTurn()->signal(SIGKILL);

        $this->startCommand('call-1');
        File::append("{$this->project}/kept.txt", "three\n");
        $this->endCommand('call-1');

        $this->assertSame(['kept.txt'], $this->sentPaths());
    }

    public function test_commands_that_end_at_the_same_moment_report_every_change_once(): void
    {
        foreach (range(1, 6) as $number) {
            $this->keepCall("call-{$number}");
        }

        $this->scan('before', 'call-1');

        foreach (range(1, 6) as $number) {
            File::put("{$this->project}/made-{$number}.txt", "{$number}\n");
        }

        $scans = [];

        foreach (range(1, 6) as $number) {
            $scans[] = $this->startScript($this->terminal(), ['after', "call-{$number}", $this->project]);
        }

        foreach ($scans as $scan) {
            $this->assertSame(0, $scan->wait()->exitCode());
        }

        $paths = $this->sentPaths();
        sort($paths);

        $this->assertSame(array_map(static fn (int $number): string => "made-{$number}.txt", range(1, 6)), $paths);
    }

    public function test_a_file_that_becomes_a_link_never_gives_what_the_link_names(): void
    {
        File::put("{$this->home}/secret.txt", "a key\n");
        $this->scanInContainer('renew', $this->project);

        File::delete("{$this->project}/kept.txt");
        symlink("{$this->home}/secret.txt", "{$this->project}/kept.txt");
        $this->scanInContainer('after', 'call-1', $this->project);

        $this->assertStringNotContainsString('a key', json_encode($this->sent(), JSON_THROW_ON_ERROR));
        $this->assertSame(['delete'], array_column($this->sent()[0]['files'], 'type'));
    }

    public function test_a_folder_that_becomes_a_link_never_gives_or_changes_what_the_link_names(): void
    {
        File::ensureDirectoryExists("{$this->home}/other");
        File::put("{$this->home}/other/a.txt", "a key\n");
        File::ensureDirectoryExists("{$this->project}/docs");
        File::put("{$this->project}/docs/a.txt", "mine\n");
        $this->scanInContainer('renew', $this->project);

        File::deleteDirectory("{$this->project}/docs");
        symlink("{$this->home}/other", "{$this->project}/docs");
        $this->scanInContainer('after', 'call-1', $this->project);
        $this->scanInContainer('after', 'call-2', $this->project);

        $this->assertStringNotContainsString('a key', json_encode($this->sent(), JSON_THROW_ON_ERROR));
        $this->assertSame("a key\n", File::get("{$this->home}/other/a.txt"));
    }

    public function test_a_link_among_many_files_never_leads_to_a_file_outside(): void
    {
        File::ensureDirectoryExists("{$this->home}/other");
        File::put("{$this->home}/other/a.txt", "a key\n");
        File::ensureDirectoryExists("{$this->project}/many");
        symlink("{$this->home}/other", "{$this->project}/many/docs");

        foreach (range(1, 2_100) as $number) {
            File::put("{$this->project}/many/file-{$number}.txt", "line\n");
        }

        $this->scanInContainer('renew', $this->project);

        File::delete("{$this->project}/many/docs");
        File::ensureDirectoryExists("{$this->project}/many/docs");
        File::put("{$this->project}/many/docs/a.txt", "mine\n");
        $this->scanInContainer('after', 'call-1', $this->project);

        $this->assertSame("a key\n", File::get("{$this->home}/other/a.txt"));
        $this->assertSame(['many/docs/a.txt'], $this->sentPaths());
        $this->assertSame("mine\n", $this->sent()[0]['files'][0]['after']);
    }

    public function test_a_name_that_reads_as_a_pattern_of_git_hides_nothing_else(): void
    {
        $this->scanInContainer('renew', $this->project);

        File::put("{$this->project}/:(glob)y", "odd\n");
        File::put("{$this->project}/plain.txt", "plain\n");
        $this->scanInContainer('after', 'call-1', $this->project);

        $this->assertSame([':(glob)y', 'plain.txt'], $this->sentPaths());
    }

    public function test_nothing_is_reported_while_git_cannot_say_what_the_project_ignores(): void
    {
        $this->scanInContainer('renew', $this->project);

        File::moveDirectory("{$this->project}/.git", "{$this->home}/away");
        File::put("{$this->project}/.git", "gitdir: {$this->home}/nowhere\n");
        File::put("{$this->project}/noise.log", "a key\n");
        File::put("{$this->project}/plain.txt", "plain\n");
        $this->scanInContainer('after', 'call-1', $this->project);

        $this->assertSame([], $this->sent());

        File::delete("{$this->project}/.git");
        File::moveDirectory("{$this->home}/away", "{$this->project}/.git");
        $this->scanInContainer('after', 'call-2', $this->project);

        $this->assertSame(['plain.txt'], $this->sentPaths());
    }

    public function test_a_repository_inside_the_project_is_not_looked_at_with_it(): void
    {
        $this->scanInContainer('renew', $this->project);

        File::ensureDirectoryExists("{$this->project}/inner/.git");
        File::put("{$this->project}/inner/a.txt", "inner\n");
        File::put("{$this->project}/plain.txt", "plain\n");
        $this->scanInContainer('after', 'call-1', $this->project);

        $this->assertSame(['plain.txt'], $this->sentPaths());
    }

    public function test_what_changes_while_a_report_is_sent_is_reported_after_it(): void
    {
        $script = base_path('app/Drivers/resources/journal-file-scan.sh');
        $second = implode("\n", [
            "printf 'three\\nfour\\n' > '{$this->project}/kept.txt'",
            "JOURNAL_ORIGIN_FILE=/nowhere sh '{$script}' after call-2 '{$this->project}'",
        ]);

        $this->scanInContainer('renew', $this->project);

        File::append("{$this->project}/kept.txt", "three\n");
        File::put("{$this->home}/meanwhile", $second);
        $this->scanInContainer('after', 'call-1', $this->project);

        $this->assertSame(['call-1', 'call-2'], array_column($this->sent(), 'call'));
        $this->assertSame("one\ntwo\nthree\n", $this->sent()[1]['files'][0]['before']);
        $this->assertSame("three\nfour\n", $this->sent()[1]['files'][0]['after']);
    }

    public function test_a_report_the_journal_refuses_is_not_sent_again_and_holds_up_no_other(): void
    {
        $this->scanInContainer('renew', $this->project);

        File::put("{$this->project}/first.txt", "first\n");
        File::put("{$this->home}/refuse", '413');
        $this->scanInContainer('after', 'call-1', $this->project);
        File::delete("{$this->home}/refuse");

        File::put("{$this->project}/second.txt", "second\n");
        $this->scanInContainer('after', 'call-2', $this->project);

        $this->assertSame(['second.txt'], $this->sentPaths());
    }

    public function test_a_report_the_journal_cannot_record_holds_up_no_other_and_is_sent_again(): void
    {
        $this->scanInContainer('renew', $this->project);

        File::put("{$this->project}/first.txt", "first\n");
        File::put("{$this->home}/refuse", '500');
        $this->scanInContainer('after', 'call-1', $this->project);

        foreach (range(1, 5) as $_) {
            $this->scanInContainer('send');
        }

        File::delete("{$this->home}/refuse");

        $this->assertSame([], $this->sent());

        File::put("{$this->project}/second.txt", "second\n");
        $this->scanInContainer('after', 'call-2', $this->project);

        $this->assertSame(['first.txt', 'second.txt'], $this->sentPaths());
    }

    public function test_a_folder_nobody_may_write_in_is_followed_too(): void
    {
        File::ensureDirectoryExists("{$this->project}/fixed");
        File::put("{$this->project}/fixed/a.txt", "one\n");
        File::chmod("{$this->project}/fixed", 0555);
        $this->scanInContainer('renew', $this->project);

        File::put("{$this->project}/fixed/a.txt", "two\n");
        $this->scanInContainer('after', 'call-1', $this->project);
        File::put("{$this->project}/fixed/a.txt", "three\n");
        $this->scanInContainer('after', 'call-2', $this->project);
        File::chmod("{$this->project}/fixed", 0755);

        $this->assertSame(["one\n" => "two\n", "two\n" => "three\n"], $this->sentTexts());
    }

    /**
     * @param  bool  $isLookedAtFirst  whether the look of the edit comes before that of the command
     */
    #[TestWith([true])]
    #[TestWith([false])]
    public function test_what_the_driver_reports_itself_is_not_of_a_command_that_runs_beside_it(bool $isLookedAtFirst): void
    {
        $this->startCommand('call-1');
        File::append("{$this->project}/kept.txt", "by the command\n");
        File::append("{$this->project}/old.txt", "by the edit\n");

        $payload = ['cwd' => $this->project, 'tool_input' => ['file_path' => "{$this->project}/old.txt"]];
        File::put("{$this->home}/server/file-scan/edit-call-2", json_encode($payload, JSON_THROW_ON_ERROR));

        if ($isLookedAtFirst) {
            $this->scan('edited', 'call-2');
        }

        $this->endCommand('call-1');

        $this->assertSame(['kept.txt'], $this->sentPaths());
    }

    public function test_an_edit_whose_own_look_was_cut_off_hides_no_later_command(): void
    {
        $payload = ['cwd' => $this->project, 'tool_input' => ['file_path' => "{$this->project}/kept.txt"]];
        $edit = "{$this->home}/server/file-scan/edit-call-0";

        File::ensureDirectoryExists(dirname($edit));
        File::put($edit, json_encode($payload, JSON_THROW_ON_ERROR));
        touch($edit, time() - 600);

        $this->startCommand('call-1');
        File::append("{$this->project}/kept.txt", "by the command\n");
        $this->endCommand('call-1');

        $this->assertSame(['kept.txt'], $this->sentPaths());
    }

    public function test_in_a_container_all_that_changed_since_the_last_look_is_of_the_agent(): void
    {
        $this->scanInContainer('renew', $this->project);

        File::append("{$this->project}/kept.txt", "three\n");
        $this->scanInContainer('after', 'call-1', $this->project);

        File::append("{$this->project}/old.txt", "from the background\n");
        $this->scanInContainer('after', '', $this->project);

        $this->assertSame(['kept.txt', 'old.txt'], $this->sentPaths());
        $this->assertSame('call-1', $this->sent()[0]['call']);
        $this->assertArrayNotHasKey('call', $this->sent()[1]);
    }

    public function test_the_files_of_a_new_copy_are_not_of_the_first_command_in_it(): void
    {
        File::put("{$this->project}/of-the-copy.txt", "just written\n");

        $this->keepCallIn("{$this->home}/.journal-scan", 'call-1', 'ls');
        $this->scanInContainer('after', 'call-1', $this->project);

        $this->assertSame([], $this->sent());
    }

    public function test_changes_the_journal_did_not_take_are_reported_once_it_does(): void
    {
        $this->scanInContainer('renew', $this->project);

        File::put("{$this->project}/fresh.txt", "hello\n");
        File::put("{$this->home}/refuse", '503');
        $this->scanInContainer('after', 'call-1', $this->project);

        $this->assertSame([], $this->sent());

        File::delete("{$this->home}/refuse");
        $this->scanInContainer('after', 'call-2', $this->project);

        $this->assertSame(['fresh.txt'], $this->sentPaths());
    }

    public function test_a_folder_without_a_repository_is_followed_without_its_hidden_files(): void
    {
        File::deleteDirectory("{$this->project}/.git");
        File::deleteDirectory("{$this->project}/work");

        $this->scanInContainer('renew', $this->project);

        File::put("{$this->project}/.cache", "hidden\n");
        File::put("{$this->project}/seen.txt", "seen\n");
        $this->scanInContainer('after', 'call-1', $this->project);

        $this->assertSame(['seen.txt'], $this->sentPaths());
    }

    public function test_an_old_empty_outbox_with_its_turn_is_removed_and_a_new_or_full_one_stays(): void
    {
        $server = "{$this->home}/server/file-scan";
        $old = time() - 2 * 86_400;

        File::ensureDirectoryExists("{$server}/outbox-old");
        File::put("{$server}/send-old.turn", '');
        touch("{$server}/send-old.turn", $old);
        touch("{$server}/outbox-old", $old);

        File::ensureDirectoryExists("{$server}/outbox-new");
        File::put("{$server}/send-new.turn", '');

        File::ensureDirectoryExists("{$server}/outbox-full");
        File::put("{$server}/send-full.turn", '');
        File::put("{$server}/outbox-full/report", '{}');
        touch("{$server}/outbox-full", $old);

        $this->scan('renew', $this->project);

        $this->assertDirectoryDoesNotExist("{$server}/outbox-old");
        $this->assertFileDoesNotExist("{$server}/send-old.turn");
        $this->assertDirectoryExists("{$server}/outbox-new");
        $this->assertFileExists("{$server}/send-new.turn");
        $this->assertDirectoryExists("{$server}/outbox-full");
        $this->assertFileExists("{$server}/send-full.turn");
    }

    /**
     * Leaves the call as the hook does, and has the script keep what it needs before the command runs.
     */
    private function startCommand(string $call, string $line = 'true'): void
    {
        $this->keepCall($call, $line);
        $this->scan('before', $call);
    }

    private function endCommand(string $call): void
    {
        File::put("{$this->home}/server/file-scan/ended-{$call}", '');
        $this->scan('after', $call, $this->project);
    }

    private function keepCall(string $call, string $line = 'true'): void
    {
        $this->keepCallIn("{$this->home}/server/file-scan", $call, $line);
    }

    /**
     * Leaves the call in the folder where the script looks for it.
     */
    private function keepCallIn(string $folder, string $call, string $line): void
    {
        $payload = json_encode([
            'cwd' => $this->project,
            'tool_input' => ['command' => $line],
        ], JSON_THROW_ON_ERROR);

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/call-{$call}", $payload);
    }

    /**
     * Runs a step of the script as in a terminal on the user's machine.
     */
    private function scan(string ...$arguments): void
    {
        $this->runScript($this->terminal(), $arguments);
    }

    /**
     * What the terminal gives the script beside what every run gets.
     *
     * @return array<string, string>
     */
    private function terminal(): array
    {
        return ['JOURNAL_SERVER_FOLDER' => "{$this->home}/server", 'JOURNAL_PROJECT_ROOT' => $this->project];
    }

    /**
     * Runs a step of the script as in the container of an agent.
     */
    private function scanInContainer(string ...$arguments): void
    {
        $this->runScript(['JOURNAL_ORIGIN_FILE' => "{$this->home}/server/origin"], $arguments);
    }

    /**
     * @param  array<string, string>  $environment
     * @param  array<array-key, string>  $arguments
     */
    private function runScript(array $environment, array $arguments): void
    {
        $result = $this->startScript($environment, $arguments)->wait();

        $this->assertSame(0, $result->exitCode(), $result->errorOutput());
    }

    /**
     * @param  array<string, string>  $environment
     * @param  array<array-key, string>  $arguments
     */
    private function startScript(array $environment, array $arguments): InvokedProcess
    {
        return $this->startShell($environment, [self::script(), ...$arguments]);
    }

    /**
     * Where the script stands.
     */
    private static function script(): string
    {
        return base_path('app/Drivers/resources/journal-file-scan.sh');
    }

    /**
     * Starts a shell with what every run of the script gets.
     *
     * @param  array<string, string>  $environment
     * @param  array<array-key, string>  $arguments
     */
    private function startShell(array $environment, array $arguments): InvokedProcess
    {
        return Process::env([
            'HOME' => $this->home,
            'PATH' => "{$this->home}/bin:".getenv('PATH'),
            'SENT' => "{$this->home}/sent",
            'REFUSE' => "{$this->home}/refuse",
            'MEANWHILE' => "{$this->home}/meanwhile",
            'JOURNAL_BUNDLE' => resource_path('terminal'),
            'JOURNAL_TOKEN' => 'token',
            ...$environment,
        ])->start(['sh', ...$arguments]);
    }

    /**
     * A program that has the turn to look from here on, until it is ended.
     */
    private function holdTurn(): InvokedProcess
    {
        $folder = "{$this->home}/server/file-scan";

        File::ensureDirectoryExists($folder);

        $holder = Process::start("exec 9> '{$folder}/look.turn' && flock 9 && echo held && exec /bin/sleep 60");

        $holder->waitUntil(static fn (string $type, string $output): bool => str_contains($output, 'held'));

        return $holder;
    }

    /**
     * What was sent to the journal, a report at a time, without the id each of them has.
     *
     * @return list<array<string, mixed>>
     */
    private function sent(): array
    {
        if (File::missing("{$this->home}/sent")) {
            return [];
        }

        return array_map(
            static fn (string $line): array => Arr::except(json_decode($line, true, flags: JSON_THROW_ON_ERROR), 'id'),
            explode("\n", trim(File::get("{$this->home}/sent"))),
        );
    }

    /**
     * The paths of all files that were sent, in their order.
     *
     * @return list<string>
     */
    private function sentPaths(): array
    {
        return array_column(array_merge(...array_column($this->sent(), 'files')), 'path');
    }

    /**
     * The text after a change by the text before it, of every file that was sent.
     *
     * @return array<string, string>
     */
    private function sentTexts(): array
    {
        return array_column(array_merge(...array_column($this->sent(), 'files')), 'after', 'before');
    }

    private function git(string $arguments): void
    {
        $line = "git -c user.name=Ada -c user.email=ada@example.com {$arguments}";

        Process::path($this->project)->run($line)->throw();
    }
}
