<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\ExecutableFinder;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * The script that reports a whole shell line, started by the commands of real lines beside mock commands. Each request goes
 * into a pipe, so it waits until the test reads it; what waits between two looks takes no time.
 */
#[TestSubject('app/Drivers/resources/journal-line-reporter.sh')]
final class LineReporterScriptTest extends EngineTestCase
{
    use RunsAgentScripts;

    private string $folder;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = $this->scriptFolder();

        posix_mkfifo("{$this->folder}/requests", 0600);
        posix_mkfifo("{$this->folder}/hold", 0600);

        $this->putCommand('sleep', ':');
        $this->putCommand('curl', 'cat > /dev/null; printf "%s\n" "$*" > "$TEST_FOLDER/requests"; printf 204');
    }

    public function test_a_line_that_ends_soon_is_reported_once_with_every_segment_and_its_code(): void
    {
        $pipeline = $this->segmentOf('one', 'echo hi').' | '.$this->segmentOf('two', 'cat');
        $result = $this->runLine("{$pipeline}; ".$this->segmentOf('three', 'sh -c "exit 3"'));

        $runs = $this->nextReport();

        $this->assertSame(["hi\n", 3], [$result->output(), $result->exitCode()]);
        $this->assertEqualsCanonicalizing(['one', 'two', 'three'], array_column($runs, 'segment'));
        $this->assertSame([0, 0, 3], array_column($runs, 'exitCode'));

        $moments = [...array_column($runs, 'startedAt'), ...array_column($runs, 'stoppedAt')];

        $this->assertCount(6, array_unique($moments, SORT_NUMERIC));
        $this->assertSame([], File::glob("{$this->folder}/journal-line-*"));
    }

    public function test_a_line_that_goes_on_is_reported_while_it_runs_and_at_its_end(): void
    {
        $line = $this->startLine(implode('; ', [
            $this->segmentOf('one', 'true'),
            $this->segmentOf('two', 'cat "$TEST_FOLDER/hold"'),
            $this->segmentOf('three', 'true'),
        ]));

        $running = $this->nextReport();

        File::put("{$this->folder}/hold", 'go on');

        $ended = $this->nextReport();

        $this->assertSame('go on', $line->wait()->output());
        $this->assertSame(['one', 'two'], array_column($running, 'segment'));
        $this->assertArrayNotHasKey('stoppedAt', $running[1]);
        $this->assertSame(['one', 'two', 'three'], array_column($ended, 'segment'));
        $this->assertSame([0, 0, 0], array_column($ended, 'exitCode'));
        $this->assertSame($running[1]['startedAt'], $ended[1]['startedAt']);
    }

    public function test_a_line_killed_halfway_still_reports_what_was_known(): void
    {
        $this->runLine(implode('; ', [
            'export LINE_SHELL=$$',
            $this->segmentOf('one', 'true'),
            $this->segmentOf('two', "sh -c 'kill -KILL \$LINE_SHELL \$PPID'"),
            $this->segmentOf('three', 'true'),
        ]));

        $runs = $this->nextReport();

        $this->assertSame(['one', 'two'], array_column($runs, 'segment'));
        $this->assertSame([0, 143], array_column($runs, 'exitCode'));
    }

    public function test_a_segment_in_the_background_is_reported_when_it_ends_after_its_line(): void
    {
        $this->runLine($this->segmentOf('--detach one', 'cat "$TEST_FOLDER/hold"').' > /dev/null & '.$this->segmentOf('two', 'true'));

        $running = $this->nextReport();

        File::put("{$this->folder}/hold", 'go on');

        $this->assertSame(['two', 'one'], array_column($running, 'segment'));
        $this->assertSame([0, 0], array_column($this->nextReport(), 'exitCode'));
    }

    /**
     * The shells the reporter runs in: one without a time limit for a read, and one with it, as the sh of a Mac is.
     *
     * @return array<string, array{string}>
     */
    public static function shells(): array
    {
        return [
            'dash' => ['dash'],
            'bash' => ['bash'],
        ];
    }

    #[DataProvider('shells')]
    public function test_a_line_that_runs_starts_no_program_while_nothing_changes_and_reports_its_end(string $shell): void
    {
        $this->useShell($shell);

        $programs = ['cat', 'jq', 'mkfifo', 'sed', ...PHP_OS_FAMILY === 'Darwin' ? [] : ['tail']];

        foreach ($programs as $program) {
            $this->countCommand($program);
        }

        // A sleep that is over at once, so a reporter that looks by the clock would start one after another.
        $this->putCommand('sleep', 'echo sleep >> "$TEST_FOLDER/started"');

        $line = $this->startLine($this->segmentOf('one', 'cat "$TEST_FOLDER/hold"'));

        $this->nextReport();

        usleep(200_000);

        File::put("{$this->folder}/started", '');

        // The window in which a reporter that looks again and again would start its programs.
        usleep(500_000);

        $this->assertSame('', File::get("{$this->folder}/started"));

        File::put("{$this->folder}/hold", 'go on');

        $ended = $this->nextReport();

        $this->assertSame('go on', $line->wait()->output());
        $this->assertSame([0], array_column($ended, 'exitCode'));
    }

    #[DataProvider('shells')]
    public function test_a_segment_in_the_background_that_is_killed_is_reported_as_stopped(string $shell): void
    {
        $this->useShell($shell);

        $segment = $this->segmentOf('--detach one', 'sh -c \'echo "$PPID" > "$TEST_FOLDER/segment"; exec cat "$TEST_FOLDER/hold"\'');

        $this->runLine("{$segment} > /dev/null & ".$this->segmentOf('two', 'true'));

        $this->nextReport();

        posix_kill((int) File::get("{$this->folder}/segment"), SIGKILL);

        $stopped = $this->nextReport();

        File::put("{$this->folder}/hold", '');

        $this->assertSame(['two', 'one'], array_column($stopped, 'segment'));
        $this->assertSame([0, 143], array_column($stopped, 'exitCode'));
    }

    public function test_a_report_the_journal_did_not_take_is_sent_again(): void
    {
        $this->putCommand('curl', implode("\n", [
            'cat > /dev/null; printf "%s\n" "$*" > "$TEST_FOLDER/requests"',
            '[ -e "$TEST_FOLDER/tried" ] && printf 204 || printf 503',
            ': > "$TEST_FOLDER/tried"',
        ]));

        $this->runLine($this->segmentOf('one', 'true'));

        $this->assertSame($this->nextReport(), $this->nextReport());
    }

    public function test_the_report_goes_to_the_signals_redis_as_one_entry_where_there_is_one(): void
    {
        File::put("{$this->folder}/signals", "journal.test:6379\n");

        $this->putCommand('socat', 'cat > "$TEST_FOLDER/requests"');

        $this->runLine($this->segmentOf('one', 'true'));

        $sent = explode("\r\n", (string) file_get_contents("{$this->folder}/requests"));
        $report = $sent[array_search('report', $sent, true) + 2];

        $this->assertSame(['AUTH agent signals', '*10', '$4', 'XADD', '$7', 'signals'], array_slice($sent, 0, 6));
        $this->assertContains('the-token', $sent);
        $this->assertSame('$'.strlen($report), $sent[array_search('report', $sent, true) + 1]);
        $this->assertSame(['one'], array_column(json_decode($report, true)['runs'], 'segment'));
    }

    public function test_a_segment_that_can_leave_no_note_reports_itself(): void
    {
        $this->runLine('export TMPDIR="$TEST_FOLDER/missing"; '.$this->segmentOf('one', 'true'));

        $request = file_get_contents("{$this->folder}/requests");

        $this->assertStringContainsString('signal=started', (string) $request);
        $this->assertStringContainsString('http://journal.test/shell-segments/one', (string) $request);
        $this->assertStringContainsString('signal=stopped', (string) file_get_contents("{$this->folder}/requests"));
    }

    /**
     * Puts a command that runs the lines on the path of the scripts.
     */
    private function putCommand(string $command, string $lines): void
    {
        File::put("{$this->folder}/bin/{$command}", "#!/bin/sh\n{$lines}\n");

        File::chmod("{$this->folder}/bin/{$command}", 0755);
    }

    /**
     * Has the reporter and what it starts run in this shell, with a tail that waits for a process as the one of Linux does.
     */
    private function useShell(string $shell): void
    {
        $found = new ExecutableFinder()->find($shell);

        if ($found === null) {
            $this->markTestSkipped("This machine has no {$shell}.");
        }

        $this->putCommand('sh', "exec {$found} \"\$@\"");

        if (PHP_OS_FAMILY === 'Darwin') {
            $this->putCommand('tail', 'while kill -0 "${3#--pid=}" 2> /dev/null; do /bin/sleep 0.05; done');
        }
    }

    /**
     * Puts a command before the one of the machine that writes down its start, and runs it.
     */
    private function countCommand(string $command): void
    {
        $found = new ExecutableFinder()->find($command, null, ['/bin', '/usr/bin']);

        $this->putCommand($command, "echo {$command} >> \"\$TEST_FOLDER/started\"\nexec {$found} \"\$@\"");
    }

    /**
     * A segment as the journal rewrites it.
     */
    private function segmentOf(string $segment, string $command): string
    {
        return "JOURNAL_LINE=line.\$\$ journal-command-executor {$segment} {$command}";
    }

    /**
     * Runs the line as a driver does, until it ended and closed its output.
     */
    private function runLine(string $line): ProcessResult
    {
        return $this->startLine($line)->wait();
    }

    /**
     * Starts the line as a driver does, whose shell outlives one that is killed.
     */
    private function startLine(string $line): InvokedProcess
    {
        return Process::env([
            ...$this->environmentIn($this->folder),
            'TEST_FOLDER' => $this->folder,
            'TMPDIR' => $this->folder,
        ])->start(['sh', '-c', 'bash -c "$1"; exit "$?"', 'driver', $line]);
    }

    /**
     * What the next report says, once it comes.
     *
     * @return list<array<string, mixed>>
     */
    private function nextReport(): array
    {
        $request = (string) file_get_contents("{$this->folder}/requests");

        $this->assertStringContainsString('http://journal.test/shell-segments/line', $request);

        $report = Str::betweenFirst($request, '--data-raw ', ' --output');

        return json_decode($report, true, flags: JSON_THROW_ON_ERROR)['runs'];
    }
}
