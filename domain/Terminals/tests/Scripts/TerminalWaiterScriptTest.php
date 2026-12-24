<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Domain\Terminals\Tests\Support\BundlesWaiter;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;
use Tests\Support\MockServer;
use Tests\Support\Terminal\KeepsRecordedRequests;

#[ScriptTest('domain/Terminals/resources/terminal/wait-for-work.sh')]
final class TerminalWaiterScriptTest extends EngineTestCase
{
    use BundlesWaiter;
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
        $this->assertSame([''], $this->requestsTo($report, $signal)->pluck('authorization')->unique()->all());
        $this->assertCount(2, $this->requestsTo($report, '/hooks/journal/processes'));
        $this->assertGreaterThanOrEqual(2, $this->requestsTo($report, $signal)->count());
    }

    public function test_it_goes_on_as_the_waiter_of_a_newer_client_without_a_restart(): void
    {
        $folder = sys_get_temp_dir().'/waiter-'.Str::random(8);
        $newer = 'c0ffee1';

        File::ensureDirectoryExists("{$folder}/chat");
        File::ensureDirectoryExists("{$folder}/{$newer}");

        $journal = MockServer::start(base_path('tests/Fixtures/Terminals/process-journal.php'), [
            'REPORT_FILE' => "{$folder}/report.jsonl",
        ]);

        File::put("{$folder}/origin", $journal->address()."\n");
        File::put("{$folder}/{$newer}/wait-for-work.sh", 'ls "$2" > "$3/left"; echo "$*" > "$3/taken"');

        $waiter = $this->waiterIn($folder, 'codex');
        $driver = 'sh "$0" codex "$1" "$2" & until test -d "$1/wake.lock"; do sleep 0.1; done; '
            .'printf "%s\n" "$3" > "$2/current"; until test -s "$2/taken"; do sleep 0.1; done';

        $result = Process::env([
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => self::RUN_TOKEN,
        ])->timeout(30)->run(['sh', '-c', $driver, $waiter, "{$folder}/chat", $folder, $newer]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertSame("codex {$folder}/chat {$folder}\n", File::get("{$folder}/taken"));
        $this->assertStringNotContainsString('wake.lock', File::get("{$folder}/left"));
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
        ])->timeout(30)->run(['sh', '-c', $driver, $waiter, "{$folder}/chat", $folder]);

        $journal->stop();

        $this->assertTrue($result->successful(), $result->errorOutput());
        $this->assertFileDoesNotExist("{$folder}/chat/disconnected");
        $signal = '/hooks/journal/terminal-work/'.str_repeat('a', 64);
        $this->assertCount(1, $this->requestsTo($report, $signal));
        $this->assertGreaterThanOrEqual(2, $this->requestsTo($report, '/hooks/journal/processes')->count());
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

    /**
     * The driver of a chat with its waiter beside it, which works until the condition holds.
     */
    private static function driverUntil(string $condition): string
    {
        return "sh \"\$0\" codex \"\$1\" \"\$2\" & until {$condition}; do sleep 0.1; done";
    }
}
