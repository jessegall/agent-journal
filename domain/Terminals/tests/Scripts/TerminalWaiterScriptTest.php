<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Domain\Terminals\Tests\Support\BundlesWaiter;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\MockServer;
use Tests\Support\Terminal\CountsPrograms;
use Tests\Support\Terminal\KeepsRecordedRequests;

#[TestSubject('domain/Terminals/resources/terminal/wait-for-work.sh')]
final class TerminalWaiterScriptTest extends EngineTestCase
{
    use BundlesWaiter;
    use CountsPrograms;
    use KeepsRecordedRequests;

    private const string RUN_TOKEN = 'token-of-the-terminal-run';

    public function test_a_changed_signal_wakes_the_waiter_after_it_skipped_unchanged_revisions(): void
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);
        $report = "{$folder}/report.jsonl";
        $revision = "{$folder}/revision";
        $display = "{$folder}/display";

        File::ensureDirectoryExists("{$folder}/chat");
        File::ensureDirectoryExists($display);

        File::put($revision, '1');

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => $report,
            'SIGNAL_REVISION_FILE' => $revision,
        ]);

        File::put("{$folder}/origin", $journal->address()."\n");

        $waiter = $this->waiterIn($folder, 'codex');
        $signal = '/hooks/journal/terminal-work/'.str_repeat('a', 64);

        $driver = 'sh "$0" codex "$1" "$2" & '
            .'until test "$(grep -c terminal-work "$3")" -ge 2; do sleep 0.1; done; '
            .'grep -c journal..processes "$3" > "$2/asked-before"; '
            .'printf 2 > "$4"; until test -s "$5/wake-line"; do sleep 0.1; done';

        $result = Process::env([
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => self::RUN_TOKEN,
            'JOURNAL_DISPLAY_FOLDER' => $display,
        ])->timeout(30)->run(['sh', '-c', $driver, $waiter, "{$folder}/chat", $folder, $report, $revision, $display]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame("A message waits.\n", File::get("{$display}/wake-line"));
        $this->assertSame("6442450944\n", File::get("{$folder}/chat/container-memory"));
        $this->assertSame("1700000000\n", File::get("{$folder}/.journal-started"));

        $signals = $this->requestsTo($report, $signal);

        $this->assertSame([''], $signals->pluck('authorization')->unique()->all());
        $this->assertSame('after=1', $signals->value('query'));
        $this->assertSame("1\n", File::get("{$folder}/asked-before"));
        $this->assertGreaterThanOrEqual(2, $this->requestsTo($report, '/hooks/journal/processes')->count());
        $this->assertGreaterThanOrEqual(2, $signals->count());
    }

    public function test_reading_an_answer_and_naming_what_lives_starts_no_program(): void
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/chat/processes");

        File::put("{$folder}/chat/container-memory", "42\n");
        File::put("{$folder}/chat/processes/ended.log.exit", '');
        File::put("{$folder}/chat/processes/left.log.left", '');

        $signal = str_repeat('a', 64).':7';
        $headers = "journal-work-signal: {$signal}\r\nJournal-Poll-Processes: yes\r\nJournal-Container-Memory: 42\r\n";

        File::put("{$folder}/headers", $headers);

        $waiter = $this->waiterIn($folder, 'codex');

        File::put("{$folder}/functions.sh", Str::beforeLast(File::get($waiter), 'main "$@"'));

        $script = 'echo $$ > "$2/chat/processes/running.log.runner"; . "$2/functions.sh"; '
            .'find_signal_offer "$2/headers"; signal=$SIGNAL_OFFER; asks_fast_polls "$2/headers" && echo fast; '
            .'take_interrupt "$2/headers" "$2/chat"; keep_container_memory "$2/headers" "$2/chat"; '
            .'echo "$signal"; live_processes "$2/chat"';

        $result = Process::env(['PATH' => $this->countingPathIn($folder)])
            ->run(['sh', '-c', $script, $waiter, 'sh', $folder]);

        $printed = explode("\n", rtrim($result->output()));

        $this->assertSame(['fast', $signal, 'ids=ended,running,left'], $printed, $result->errorOutput());
        $this->assertSame([], $this->startedIn($folder)->pluck('name')->unique()->values()->all());
    }

    #[TestWith(['10 19', 'yes', 'rests'], 'gives way and had a turn')]
    #[TestWith(['10 19', 'no', 'busy'], 'gives way and has no window of its own')]
    #[TestWith(['0 31', 'yes', ''], 'ordinary')]
    #[TestWith(['', 'yes', ''], 'gone')]
    public function test_a_low_priority_of_the_driver_is_reported(string $priority, string $isHeadless, string $state): void
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/chat");
        File::put("{$folder}/chat/headless", '');
        File::put("{$folder}/chat/session", "session-1\n");

        touch("{$folder}/chat/headless", time() - 60);

        $waiter = $this->waiterIn($folder, 'codex');

        File::put("{$folder}/functions.sh", Str::beforeLast(File::get($waiter), 'main "$@"'));

        $script = '. "$2/functions.sh"; ps() { echo "$PRIORITY"; }; '
            .'LOW_PRIORITY=$(! is_put_back 1 || echo yes); print_priority_line "$2/chat"';

        $result = Process::env([
            'PRIORITY' => $priority,
            'JOURNAL_HEADLESS' => $isHeadless,
        ])->run(['sh', '-c', $script, $waiter, 'sh', $folder]);

        $line = $state === '' ? '' : "header = \"Journal-Low-Priority: {$state}\"\n";

        $this->assertSame($line, $result->output(), $result->errorOutput());
    }

    public function test_an_idle_waiter_holds_at_most_three_questions_in_a_minute(): void
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/chat");
        File::ensureDirectoryExists("{$folder}/bin");

        File::put("{$folder}/clock", "1000\n");
        File::put("{$folder}/revision", '1');

        File::put("{$folder}/bin/date", <<<'SH'
            #!/bin/sh
            if [ "$1" = +%s ]; then
                read -r now < "$WAITER_TRIAL/clock"
                printf '%s\n' "$now"
                exit 0
            fi
            export PATH="${PATH#*:}"
            exec date "$@"
            SH);

        File::put("{$folder}/bin/curl", <<<'SH'
            #!/bin/sh
            url=
            limit=0
            for argument do
                [ "$url" != -m ] || limit=$argument
                url=$argument
            done
            case "$url" in
                */terminal-work/*\?after=*)
                    read -r now < "$WAITER_TRIAL/clock"
                    if [ "$now" -lt 1060 ]; then
                        printf '%s %s\n' "$now" "${url##*after=}" >> "$WAITER_TRIAL/checks"
                    fi
                    elapsed=$limit
                    [ "$elapsed" -lt 25 ] || elapsed=25
                    now=$((now + elapsed))
                    printf '%s\n' "$now" > "$WAITER_TRIAL/clock"
                    [ "$now" -lt 1060 ] || : > "$WAITER_TRIAL/done"
                    [ "$elapsed" -eq 25 ] || exit 28
                    printf '1'
                    exit 0
                    ;;
            esac
            export PATH="${PATH#*:}"
            exec curl "$@"
            SH);

        File::chmod("{$folder}/bin/curl", 0755);
        File::chmod("{$folder}/bin/date", 0755);

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => "{$folder}/report.jsonl",
            'SIGNAL_REVISION_FILE' => "{$folder}/revision",
        ]);

        File::put("{$folder}/origin", $journal->address()."\n");

        $waiter = $this->waiterIn($folder, 'codex');
        $driver = self::driverUntil("test -f {$folder}/done");

        $result = Process::env([
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => self::RUN_TOKEN,
            'PATH' => "{$folder}/bin:".getenv('PATH'),
            'WAITER_TRIAL' => $folder,
        ])->timeout(30)->run(['sh', '-c', $driver, $waiter, "{$folder}/chat", $folder]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());

        $checks = File::lines("{$folder}/checks")->filter()->values()->all();

        $this->assertSame(['1000 1', '1025 1', '1050 1'], $checks);
    }

    /**
     * One waiter stands beside each agent, so with twenty agents each program here starts twenty times a minute. A
     * number here only goes down.
     */
    #[TestWith([false, 18], 'at rest')]
    #[TestWith([true, 36], 'with two processes')]
    public function test_a_waiter_starts_only_a_few_programs_a_minute_while_nothing_changes(
        bool $isAtWork,
        int $most,
    ): void {
        $state = $isAtWork ? 'work' : 'rest';
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);

        $counted = Process::timeout(30)
            ->run(['sh', base_path('tests/Hooks/count-waiter.sh'), base_path(), $folder, $state])
            ->throw();

        File::deleteDirectory($folder);

        $this->assertStringStartsWith("programs a waiter starts in a minute at {$state}=", $counted->output());
        $this->assertLessThanOrEqual($most, (int) Str::after($counted->output(), '='), $counted->errorOutput());
    }

    public function test_it_goes_on_as_the_waiter_of_a_newer_client_beside_the_same_driver(): void
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);
        $newer = 'c0ffee1';

        File::ensureDirectoryExists("{$folder}/chat");
        File::ensureDirectoryExists("{$folder}/{$newer}");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => "{$folder}/report.jsonl",
        ]);

        File::put("{$folder}/origin", $journal->address()."\n");
        File::put("{$folder}/{$newer}/wait-for-work.sh", 'ls "$2" > "$3/left"; echo "$PPID" > "$3/beside"; echo "$*" > "$3/taken"');

        $waiter = $this->waiterIn($folder, 'codex');

        $driver = 'echo "$$" > "$2/driver"; sh "$0" codex "$1" "$2" & until test -d "$1/wake.lock"; do sleep 0.1; done; '
            .'printf "%s\n" "$3" > "$2/current"; until test -s "$2/taken"; do sleep 0.1; done';

        $result = Process::env([
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => self::RUN_TOKEN,
        ])->timeout(30)->run(['sh', '-c', $driver, $waiter, "{$folder}/chat", $folder, $newer]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame("codex {$folder}/chat {$folder}\n", File::get("{$folder}/taken"));
        $this->assertStringNotContainsString('wake.lock', File::get("{$folder}/left"));
        $this->assertSame(File::get("{$folder}/driver"), File::get("{$folder}/beside"));
    }

    public function test_it_starts_again_from_its_own_files_once_those_are_repaired(): void
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/chat");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => "{$folder}/report.jsonl",
        ]);

        // A client stands in a folder named by its digest, and this one is the newest there is.
        File::moveDirectory(dirname($this->waiterIn($folder, 'codex')), "{$folder}/c0ffee1");

        $waiter = "{$folder}/c0ffee1/wait-for-work.sh";

        File::put("{$folder}/origin", $journal->address()."\n");
        File::put("{$folder}/current", "c0ffee1\n");
        File::put("{$folder}/repaired", 'echo "$*" > "$3/taken"');

        $driver = 'sh "$0" codex "$1" "$2" & until test -d "$1/wake.lock"; do sleep 0.1; done; '
            .'mv "$2/repaired" "$0"; : > "$1/files-repaired"; until test -s "$2/taken"; do sleep 0.1; done';

        $result = Process::env([
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => self::RUN_TOKEN,
        ])->timeout(30)->run(['sh', '-c', $driver, $waiter, "{$folder}/chat", $folder]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame("codex {$folder}/chat {$folder}\n", File::get("{$folder}/taken"));
    }

    #[TestWith(['codex'])]
    #[TestWith(['claude'])]
    public function test_a_display_of_an_older_client_is_named_the_newer_one(string $driver): void
    {
        $folder = $this->folderWithDisplay();

        File::put("{$folder}/display/client", "{$folder}/older\n");

        $this->signBeside($folder, $driver, $this->waiterIn($folder, $driver));

        $this->assertSame("{$folder}/bundle\n", File::get("{$folder}/display/newer-client"));
    }

    public function test_a_display_that_already_runs_this_client_is_named_no_other(): void
    {
        $folder = $this->folderWithDisplay();

        File::put("{$folder}/display/client", "{$folder}/bundle\n");

        $this->signBeside($folder, 'codex', $this->waiterIn($folder, 'codex'));

        $this->assertFileDoesNotExist("{$folder}/display/newer-client");
    }

    #[TestWith(['codex'])]
    #[TestWith(['claude'])]
    public function test_a_driver_started_by_an_older_client_runs_on_with_an_older_display(string $driver): void
    {
        $folder = $this->folderWithDisplay();

        File::put("{$folder}/chat/started-with", "{$folder}/older\n");

        $this->signBeside($folder, $driver, $this->waiterIn($folder, $driver));

        $this->assertFileDoesNotExist("{$folder}/chat/restart");
        $this->assertFileDoesNotExist("{$folder}/display/disconnected");
        $this->assertFileDoesNotExist("{$folder}/display/newer-client");
    }

    public function test_claude_gets_the_hooks_of_this_client_beside_what_the_user_chose(): void
    {
        $folder = $this->folderWithDisplay();
        $waiter = $this->waiterIn($folder, 'claude');

        $hook = static fn (string $command): array => ['hooks' => ['Stop' => [['command' => $command]]]];

        File::put("{$folder}/bundle/claude-settings.json", json_encode($hook('__HOOK__ claude Stop')));
        File::put("{$folder}/chat/settings.json", json_encode([
            'theme' => 'dark',
            ...$hook('older'),
        ]));

        $this->signBeside($folder, 'claude', $waiter);

        $settings = File::json("{$folder}/chat/settings.json");

        $this->assertSame('dark', $settings['theme']);
        $this->assertStringContainsString('journal-hook.sh', data_get($settings, 'hooks.Stop.0.command'));
        $this->assertFileDoesNotExist("{$folder}/chat/settings.json.new");
    }

    public function test_a_question_that_is_gone_from_the_terminal_is_told_with_one_sign(): void
    {
        $folder = $this->folderWithDisplay();
        $report = "{$folder}/report.jsonl";
        $waiter = $this->waiterIn($folder, 'codex');

        $journal = MockServer::start(
            base_path('tests/Fixtures/Terminals/process-journal.php'),
            ['REPORT_FILE' => $report],
        );

        File::put("{$folder}/functions.sh", Str::beforeLast(File::get($waiter), 'main "$@"'));
        File::put("{$folder}/display/asks", "AskUserQuestion\n");

        // The functions of the waiter, with a sign as often as its loop may give one.
        $script = 'cd "$1/bundle"; . "$1/functions.sh"; sign() { sign_connection "$1" "$2/chat" "" no; }; '
            .'follow_question "$1/chat"; sign "$2" "$1"; rm "$1/display/asks"; '
            .'follow_question "$1/chat" && sign "$2" "$1"; follow_question "$1/chat"; sign "$2" "$1"';

        $result = Process::env([
            'JOURNAL_TOKEN' => self::RUN_TOKEN,
            'JOURNAL_DISPLAY_FOLDER' => "{$folder}/display",
        ])->run(['sh', '-c', $script, "{$folder}/bundle/wait-for-work.sh", $folder, $journal->address()]);

        $journal->stop();

        $signs = $this->requestsTo($report, '/terminal/sessions/sign');

        $this->assertSame(['', 'yes', ''], $signs->pluck('questionEnded')->all(), $result->errorOutput());
    }

    public function test_the_choice_for_a_waiting_menu_comes_with_a_sign_and_is_left_for_the_display(): void
    {
        $folder = $this->folderWithDisplay();
        $report = "{$folder}/report.jsonl";
        $waiter = $this->waiterIn($folder, 'codex');
        $name = str_repeat('b', 64);

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => $report,
            'MENU_ANSWER_FILE' => "{$folder}/answer",
        ]);

        File::put("{$folder}/functions.sh", Str::beforeLast(File::get($waiter), 'main "$@"'));
        File::put("{$folder}/display/menu-waits", "{$name}\n");

        $script = <<<'SHELL'
            cd "$1/bundle"; . "$1/functions.sh"
            sign() { sign_connection "$2" "$1/chat" ""; take_sign_reply "$2" "$1/chat/sign.headers" ""; }
            echo wait > "$1/answer"; sign "$1" "$2"
            [ -e "$1/display/menu-choice" ] || echo waits
            echo 3 > "$1/answer"; sign "$1" "$2"
            cat "$1/display/menu-choice"
            rm "$1/display/menu-waits" "$1/display/menu-choice"; sign "$1" "$2"
            [ -e "$1/display/menu-choice" ] || echo nothing
            SHELL;

        $result = Process::env([
            'JOURNAL_TOKEN' => self::RUN_TOKEN,
            'JOURNAL_DISPLAY_FOLDER' => "{$folder}/display",
        ])->run(['sh', '-c', $script, "{$folder}/bundle/wait-for-work.sh", $folder, $journal->address()]);

        $journal->stop();

        $this->assertSame("waits\n{$name} 3\nnothing\n", $result->output(), $result->errorOutput());
        $this->assertSame(
            [$name, $name, ''],
            $this->requestsTo($report, '/terminal/sessions/sign')->pluck('menuWaits')->all(),
        );
    }

    public function test_an_answer_with_the_question_about_newer_files_leaves_it_for_the_display(): void
    {
        $folder = $this->folderWithDisplay();
        $waiter = $this->waiterIn($folder, 'codex');
        File::put("{$folder}/functions.sh", Str::beforeLast(File::get($waiter), 'main "$@"'));
        File::put("{$folder}/headers", "HTTP/1.1 204\r\nJournal-Asks-Updates: yes\r\n");

        $result = Process::env([
            'JOURNAL_DISPLAY_FOLDER' => "{$folder}/display",
            'JOURNAL_DISPLAY_ASKS_UPDATES' => 'yes',
            'JOURNAL_DISPLAY_TELLS_QUESTION' => 'yes',
        ])->run(['sh', '-c', 'cd "$1/bundle"; . "$1/functions.sh"; take_update_question "$1/headers"; '
            .'tells_update_question && echo tells', "{$folder}/bundle/wait-for-work.sh", $folder]);

        $this->assertSame("tells\n", $result->output(), $result->errorOutput());
        $this->assertFileExists("{$folder}/display/ask-updates");

        File::put("{$folder}/headers", "HTTP/1.1 204\r\nJournal-Asks-Updates: yes\r\nJournal-Client-Digest: abc123\r\n");

        Process::env(['JOURNAL_DISPLAY_FOLDER' => "{$folder}/display", 'JOURNAL_DISPLAY_ASKS_UPDATES' => 'yes'])
            ->run(['sh', '-c', 'cd "$1/bundle"; . "$1/functions.sh"; take_update_question "$1/headers"', 'sh', $folder])
            ->throw();

        $this->assertSame("abc123\n", File::get("{$folder}/display/ask-updates"));
    }

    public function test_a_yes_once_fetches_the_version_it_was_for_and_ends_with_another(): void
    {
        $folder = $this->folderWithDisplay();
        $waiter = $this->waiterIn($folder, 'codex');
        $offered = str_repeat('a', 64);
        $own = str_repeat('b', 64);
        File::put("{$folder}/functions.sh", Str::beforeLast(File::get($waiter), 'main "$@"'));
        File::put("{$folder}/headers", "HTTP/1.1 204\r\nJournal-Client-Digest: {$offered}\r\n");
        File::put("{$folder}/display/update-once", "{$offered}\n");

        File::put("{$folder}/functions.sh", File::get("{$folder}/functions.sh")
            ."\nfetch_newer_files() { echo \"\$UPDATE_YES \$2\" > '{$folder}/fetched'; }\n");

        $take = 'cd "$1/bundle"; . "$1/functions.sh"; take_sign_reply https://journal.test "$1/headers" "$2"; wait';
        $environment = ['JOURNAL_DISPLAY_FOLDER' => "{$folder}/display"];

        Process::env($environment)->run(['sh', '-c', $take, 'sh', $folder, $own])->throw();

        $this->assertSame("{$offered} {$offered}\n", File::get("{$folder}/fetched"));

        File::delete("{$folder}/fetched");
        File::put("{$folder}/headers", "HTTP/1.1 204\r\nJournal-Client-Digest: {$own}\r\n");

        Process::env($environment)->run(['sh', '-c', $take, 'sh', $folder, str_repeat('c', 64)])->throw();

        $this->assertFileDoesNotExist("{$folder}/fetched");
        $this->assertFileDoesNotExist("{$folder}/display/update-once");
    }

    public function test_a_missing_signal_returns_to_polling_without_disconnecting(): void
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);
        $report = "{$folder}/report.jsonl";

        File::ensureDirectoryExists("{$folder}/chat");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => $report,
            'SIGNAL_REVISION_FILE' => "{$folder}/missing",
        ]);

        File::put("{$folder}/origin", $journal->address()."\n");

        $waiter = $this->waiterIn($folder, 'codex');
        $driver = self::driverUntil("test \"$(grep -c 'processes\",' {$report})\" -ge 2");

        $result = Process::env([
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => self::RUN_TOKEN,
            'HOME' => $folder,
        ])->timeout(30)->run(['sh', '-c', $driver, $waiter, "{$folder}/chat", $folder]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertFileDoesNotExist("{$folder}/chat/disconnected");

        $signal = '/hooks/journal/terminal-work/'.str_repeat('a', 64);

        $this->assertCount(1, $this->requestsTo($report, $signal));

        $marks = $this->requestsTo($report, '/hooks/journal/processes')->pluck('machineMark');

        $this->assertGreaterThanOrEqual(2, $marks->count());
        $this->assertCount(1, $marks->unique());
        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $marks->first());
    }

    public function test_a_process_the_journal_started_runs_beside_the_chat_and_reports_with_its_own_key(): void
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);
        $report = "{$folder}/report.jsonl";

        File::ensureDirectoryExists("{$folder}/chat");
        File::ensureDirectoryExists("{$folder}/display");
        File::ensureDirectoryExists("{$folder}/my project");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => $report,
            'PROCESS_COMMAND' => 'pwd -P',
            'WAKE_LINE' => "A message waits.\n",
        ]);

        File::put("{$folder}/origin", $journal->address()."\n");

        $waiter = $this->waiterIn($folder, 'codex');

        $driver = self::driverUntil(implode(' && ', [
            "grep -q exitCode {$report}",
            "grep -q 'process-1.*output' {$report}",
            "grep -q '\"takesWake\":\"no\"' {$report}",
            "test -s {$folder}/display/wake-line",
        ]));

        $result = Process::env([
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => self::RUN_TOKEN,
            'JOURNAL_DISPLAY_FOLDER' => "{$folder}/display",
        ])
            ->timeout(30)
            ->run(['sh', '-c', $driver, $waiter, "{$folder}/chat", "{$folder}/my project"]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());

        $requests = $this->requestsTo($report, '/hooks/journal/processes');
        $signals = $this->requestsTo($report, '/shell-segments/process-1');
        $output = $this->requestsTo($report, '/shell-segments/process-1/output')->last();

        $this->assertSame(['Bearer '.self::RUN_TOKEN], $requests->pluck('authorization')->unique()->values()->all());
        $this->assertSame(['Bearer key-of-process-1'], $signals->pluck('authorization')->unique()->values()->all());
        $this->assertSame(realpath("{$folder}/my project")."\n", $output['body'] ?? '');
        $this->assertSame(0, json_decode((string) $signals->pluck('body')->last(), true)['exitCode']);

        $this->assertSame("A message waits.\n", File::get("{$folder}/display/wake-line"));
        $this->assertSame(['yes', 'no'], $requests->pluck('takesWake')->unique()->values()->all());
        $this->assertCount(0, $this->requestsTo($report, '/hooks/journal/wake'));
    }

    public function test_a_process_stopped_in_the_same_answer_that_starts_it_never_runs_and_reports_its_stop(): void
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);
        $report = "{$folder}/report.jsonl";

        File::ensureDirectoryExists("{$folder}/chat");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => $report,
            'PROCESS_COMMAND' => "touch {$folder}/ran",
            'STOP_AT_ONCE' => '1',
        ]);

        File::put("{$folder}/origin", $journal->address()."\n");

        $result = Process::env([
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => self::RUN_TOKEN,
        ])
            ->timeout(30)
            ->run([
                'sh',
                '-c',
                self::driverUntil("grep -q stopped {$report} && test ! -e {$folder}/chat/processes/process-1.log.stop"),
                $this->waiterIn($folder, 'codex'),
                "{$folder}/chat",
                $folder,
            ]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());

        $end = json_decode((string) $this->requestsTo($report, '/shell-segments/process-1')
            ->pluck('body')
            ->last(), true);

        $this->assertFileDoesNotExist("{$folder}/ran");
        $this->assertSame('stopped', $end['signal']);
        $this->assertSame(143, $end['exitCode']);
        $this->assertFileDoesNotExist("{$folder}/chat/processes/process-1.log.stop");
    }

    public function test_a_part_of_a_shell_line_the_journal_stops_ends_and_its_end_is_reported(): void
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);
        $report = "{$folder}/report.jsonl";
        $segmentId = (string) Str::ulid();

        File::ensureDirectoryExists("{$folder}/chat/commands");
        File::ensureDirectoryExists("{$folder}/bin");

        File::copy(
            base_path('app/Drivers/resources/journal-command-executor.sh'),
            "{$folder}/bin/journal-command-executor",
        );

        File::chmod("{$folder}/bin/journal-command-executor", 0755);

        $running = Process::env([
            'JOURNAL_ORIGIN_FILE' => "{$folder}/no-origin",
            'JOURNAL_BUNDLE' => resource_path('terminal'),
            'JOURNAL_COMMANDS_FOLDER' => "{$folder}/chat/commands",
        ])
            ->start(
                ['sh', '-c', "{$folder}/bin/journal-command-executor {$segmentId} sleep 60; touch {$folder}/after"],
            );

        while (! File::exists("{$folder}/chat/commands/{$segmentId}")) {
            Sleep::for(20)->milliseconds();
        }

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => $report,
            'PROCESS_COMMAND' => 'true',
            'STOPPED_PART' => $segmentId,
        ]);

        File::put("{$folder}/origin", $journal->address()."\n");

        $result = Process::env([
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => self::RUN_TOKEN,
        ])
            ->timeout(30)
            ->run([
                'sh',
                '-c',
                "sh \"\$0\" codex \"\$1\" \"\$2\" & until grep -q signal=stopped {$report}; do sleep 0.1; done",
                $this->waiterIn($folder, 'codex'),
                "{$folder}/chat",
                $folder,
            ]);

        $journal->stop();

        $end = $this->requestsTo($report, "/shell-segments/{$segmentId}")->sole();

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertFalse($running->running());
        $this->assertFileDoesNotExist("{$folder}/after");
        $this->assertContains("ids={$segmentId}", $this->requestsIn($report)->pluck('commands')->all());
        $this->assertSame('Bearer '.self::RUN_TOKEN, $end['authorization']);
        $this->assertStringContainsString('signal=stopped&exitCode=143&at=', $end['body']);
    }

    public function test_a_part_that_still_runs_in_a_container_after_its_stop_stays_live_until_it_is_gone(): void
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);
        $report = "{$folder}/report.jsonl";
        $segmentId = (string) Str::ulid();
        $left = "{$folder}/chat/processes/{$segmentId}.log.left";

        // Stands for the container the part reached: it says whether something of the part is left there.
        File::ensureDirectoryExists("{$folder}/chat/commands");

        File::put("{$folder}/chat/commands/{$segmentId}.1", "shell\n/\n--\nsh\n{$folder}/container\n");
        File::put("{$folder}/container", "cat > /dev/null; echo journal-left=yes\n");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => $report,
            'PROCESS_COMMAND' => 'true',
            'STOPPED_PART' => $segmentId,
        ]);

        File::put("{$folder}/origin", $journal->address()."\n");

        $waiter = $this->waiterIn($folder, 'codex');

        $waitUntil = fn (string $condition): ProcessResult => Process::env([
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => self::RUN_TOKEN,
        ])->timeout(30)->run([
            'sh',
            '-c',
            // The waiter of a chat holds a lock, so it ends before the next one starts.
            "sh \"\$0\" codex \"\$1\" \"\$2\" & until {$condition}; do sleep 0.05; done; kill \$!; wait; true",
            $waiter,
            "{$folder}/chat",
            $folder,
        ]);

        $waitUntil("test -f {$left}")->throw();

        $this->assertCount(0, $this->requestsTo($report, "/shell-segments/{$segmentId}"));

        File::put("{$folder}/container", "cat > /dev/null; echo journal-left=no\n");

        $waitUntil("grep -q signal=stopped {$report}")->throw();

        $journal->stop();

        $this->assertCount(1, $this->requestsTo($report, "/shell-segments/{$segmentId}"));
        $this->assertStringContainsString($segmentId, $this->requestsIn($report)->pluck('live')->implode(' '));
        $this->assertFileDoesNotExist($left);
    }

    public function test_a_chat_the_journal_ended_is_marked_disconnected_for_the_command_and_the_display(): void
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/chat");
        File::ensureDirectoryExists("{$folder}/display");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => "{$folder}/report.jsonl",
            'WAKE_STATUS' => '401',
        ]);

        File::put("{$folder}/origin", $journal->address()."\n");

        $waiter = $this->waiterIn($folder, 'codex');
        $areMarked = "test -e {$folder}/chat/disconnected && test -e {$folder}/display/disconnected";
        $driver = self::driverUntil($areMarked).'; wait; true';

        $environment = [
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => self::RUN_TOKEN,
            'JOURNAL_DISPLAY_FOLDER' => "{$folder}/display",
        ];

        $result = Process::env($environment)
            ->timeout(30)
            ->run(['sh', '-c', $driver, $waiter, "{$folder}/chat", $folder]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertFileExists("{$folder}/chat/disconnected");
        $this->assertFileExists("{$folder}/display/disconnected");
        $this->assertCount(1, $this->requestsTo("{$folder}/report.jsonl", '/hooks/journal/processes'));
    }

    public function test_a_queued_process_runs_once_in_the_same_folder_after_the_waiter_was_started_again(): void
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);
        $report = "{$folder}/report.jsonl";

        File::ensureDirectoryExists("{$folder}/chat");
        File::ensureDirectoryExists("{$folder}/copy");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => $report,
            'PROCESS_COMMAND' => "touch {$folder}/started; sleep 1; echo first >> {$folder}/ran",
            'QUEUED_COMMAND' => "pwd -P >> {$folder}/ran",
        ]);

        File::put("{$folder}/origin", $journal->address()."\n");

        $waiter = 'sh "$0" codex "$1" "$2" &';
        $untilStarted = "while [ ! -e {$folder}/started ]; do sleep 0.1; done; kill -9 \$!;";
        $isGivenTwice = "[ \"\$(cat {$report}.given-queued 2> /dev/null)\" = .. ]";
        $isEndReported = "grep -q 'process-2\".*exitCode' {$report}";
        $untilEnded = "until {$isGivenTwice} && {$isEndReported}; do sleep 0.1; done";

        $result = Process::env([
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => self::RUN_TOKEN,
        ])
            ->timeout(30)
            ->run([
                'sh',
                '-c',
                "{$waiter} {$untilStarted} {$waiter} {$untilEnded}",
                $this->waiterIn($folder, 'codex'),
                "{$folder}/chat",
                "{$folder}/copy",
            ]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());

        $endsOf = fn (string $process): int => $this->requestsTo($report, "/shell-segments/{$process}")
            ->filter(static fn (array $request): bool => str_contains((string) $request['body'], 'exitCode'))
            ->count();

        $this->assertSame("first\n".realpath("{$folder}/copy")."\n", File::get("{$folder}/ran"));
        $this->assertSame([1, 1], [$endsOf('process-1'), $endsOf('process-2')]);
    }

    public function test_an_end_the_journal_never_took_is_reported_and_no_line_replaces_the_one_that_waits(): void
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);
        $report = "{$folder}/report.jsonl";

        File::ensureDirectoryExists("{$folder}/chat/processes");
        File::ensureDirectoryExists("{$folder}/display");

        File::put(
            "{$folder}/chat/processes/process-0.log.exit",
            "key-of-process-0\n{\"signal\":\"stopped\",\"exitCode\":3}\n",
        );

        File::put("{$folder}/chat/processes/process-0.log", "the last line\n");
        File::put("{$folder}/display/wake-line", 'the first line');

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => $report,
            'INTERRUPT' => 'yes',
        ]);

        File::put("{$folder}/origin", $journal->address()."\n");

        $result = Process::env([
            'JOURNAL_DISPLAY_FOLDER' => "{$folder}/display",
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => self::RUN_TOKEN,
        ])
            ->timeout(30)
            ->run([
                'sh',
                '-c',
                self::driverUntil(implode(' && ', [
                    "test -e {$folder}/display/interrupt",
                    "grep -q 'process-0.*output' {$report}",
                    "test ! -e {$folder}/chat/processes/process-0.log.exit",
                ])),
                $this->waiterIn($folder, 'codex'),
                "{$folder}/chat",
                $folder,
            ]);

        $journal->stop();

        $end = $this->requestsTo($report, '/shell-segments/process-0')->sole();

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame('Bearer key-of-process-0', $end['authorization']);
        $this->assertSame(3, json_decode((string) $end['body'], true)['exitCode']);

        $printed = $this->requestsTo($report, '/shell-segments/process-0/output')->sole();

        $this->assertSame("the last line\n", $printed['body']);
        $this->assertFileDoesNotExist("{$folder}/chat/processes/process-0.log.exit");
        $this->assertSame('the first line', File::get("{$folder}/display/wake-line"));
        $this->assertFileExists("{$folder}/display/interrupt");
        $this->assertCount(0, $this->requestsTo($report, '/hooks/journal/wake'));

        $polls = $this->requestsTo($report, '/hooks/journal/processes');

        $this->assertSame(['no'], $polls->pluck('takesWake')->unique()->values()->all());
    }

    public function test_it_ends_when_the_folder_of_its_chat_is_gone_while_the_driver_runs(): void
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/chat");

        File::put("{$folder}/origin", "http://127.0.0.1:9\n");

        $waiter = $this->waiterIn($folder, 'codex');

        // The waiter may write in the folder while it goes, which leaves it standing: it is taken away until it is gone.
        $driver = <<<'SHELL'
            sh "$0" codex "$1" "$2" &
            while [ ! -d "$1/wake.lock" ]; do sleep 0.1; done
            while [ -d "$1" ]; do rm -rf "$1"; done
            wait
            SHELL;

        $result = Process::env(['JOURNAL_ORIGIN_FILE' => "{$folder}/origin"])
            ->timeout(10)
            ->run(['sh', '-c', $driver, $waiter, "{$folder}/chat", $folder]);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertDirectoryDoesNotExist("{$folder}/chat");
    }

    public function test_a_hook_of_a_turn_without_a_window_never_waits_for_work(): void
    {
        $folder = $this->folderWithDisplay();

        File::put("{$folder}/origin", "http://127.0.0.1:9\n");

        $environment = [
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_HEADLESS' => 'yes',
        ];

        // The shell is the driver here, and it waits for its hook to end.
        $driver = 'sh "$0" claude "$1" "$2"; ls "$1"';

        $result = Process::env($environment)
            ->timeout(10)
            ->run(['sh', '-c', $driver, $this->waiterIn($folder, 'claude'), "{$folder}/chat", $folder]);

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame('', trim($result->output()));
    }

    /**
     * A folder for a waiter, with the folder of a chat and that of the display around its driver.
     */
    private function folderWithDisplay(): string
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/chat");
        File::ensureDirectoryExists("{$folder}/display");

        return $folder;
    }

    /**
     * Runs a driver with the waiter beside it until the waiter gave its first sign; fails when the driver was ended.
     */
    private function signBeside(string $folder, string $driver, string $waiter): void
    {
        $report = "{$folder}/report.jsonl";

        $journal = MockServer::start(
            base_path('tests/Fixtures/Terminals/process-journal.php'),
            ['REPORT_FILE' => $report],
        );

        File::put("{$folder}/origin", $journal->address()."\n");

        // The waiter ends by itself a moment after its driver, and nothing here reads what it prints.
        $script = 'sh "$0" "$1" "$2" "$3" > /dev/null 2>&1 & until grep -qF "sessions\\/sign" "$4"; do sleep 0.1; done';
        $command = ['sh', '-c', $script, $waiter, $driver, "{$folder}/chat", $folder, $report];

        $result = Process::env([
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => self::RUN_TOKEN,
            'JOURNAL_DISPLAY_FOLDER' => "{$folder}/display",
            'JOURNAL_PROJECT_ROOT' => $folder,
            'HOME' => $folder,
        ])->timeout(30)->run($command);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());
    }

    /**
     * The driver of a chat with its waiter beside it, which works until the condition holds.
     */
    private static function driverUntil(string $condition): string
    {
        return "sh \"\$0\" codex \"\$1\" \"\$2\" & until {$condition}; do sleep 0.1; done";
    }
}
