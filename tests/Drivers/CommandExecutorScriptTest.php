<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Testing\Attributes\ScriptTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

/**
 * The script in the agent image that runs one command of a shell line, run for real beside mock programs.
 */
#[ScriptTest('app/Drivers/resources/journal-command-executor.sh')]
final class CommandExecutorScriptTest extends EngineTestCase
{
    use RunsAgentScripts;

    public function test_a_command_keeps_its_input_its_output_and_its_exit_code(): void
    {
        $result = Process::env($this->environmentIn($this->scriptFolder()))->input('given')->run([
            'journal-command-executor',
            'segment-1',
            'sh',
            '-c',
            'cat; echo wrong >&2; exit 3',
        ]);

        $this->assertSame('given', $result->output());
        $this->assertSame("wrong\n", $result->errorOutput());
        $this->assertSame(3, $result->exitCode());
    }

    public function test_both_signals_go_to_the_signals_redis_on_one_connection(): void
    {
        $folder = $this->scriptFolder();

        $this->nameSignalsRedis($folder, "cat > \"{$folder}/sent\"");

        posix_mkfifo("{$folder}/sent", 0600);

        $result = $this->execute($folder, 'false');
        $sent = (string) file_get_contents("{$folder}/sent");
        $lines = explode("\r\n", $sent);

        $this->assertSame(1, $result->exitCode());

        $this->assertSame([
            'AUTH agent signals',
            'XADD signals MAXLEN ~ 10000 * token the-token segment segment-1 signal started exitCode 0',
            'XADD signals MAXLEN ~ 10000 * token the-token segment segment-1 signal stopped exitCode 1',
        ], array_slice($lines, 0, 3));
    }

    public function test_a_command_runs_as_ever_when_the_signals_redis_is_away(): void
    {
        $folder = $this->scriptFolder();

        $this->nameSignalsRedis($folder, 'exit 1');

        $this->assertSame(1, $this->execute($folder, 'false')->exitCode());
    }

    public function test_a_segment_runs_at_once_while_the_journal_is_slow_and_its_start_comes_before_its_end(): void
    {
        $folder = $this->scriptFolder();

        $this->holdCurl($folder);

        $started = hrtime(true);

        Process::env($this->environmentIn($folder))->run([
            'sh',
            "{$folder}/bin/journal-command-executor",
            'segment-1',
            'true',
        ])->throw();

        $seconds = (hrtime(true) - $started) / 1e9;
        $calls = $this->repliedCall($folder).$this->repliedCall($folder);

        $this->assertLessThan(1, $seconds);
        $this->assertStringContainsString('/shell-segments/segment-1', $calls);
        $this->assertLessThan(strpos($calls, 'signal=stopped'), strpos($calls, 'signal=started'));
    }

    public function test_a_detached_segment_runs_in_a_session_of_its_own_and_still_reports_its_end(): void
    {
        $folder = $this->scriptFolder();

        $this->holdCurl($folder);

        File::put("{$folder}/bin/setsid", "#!/bin/sh\necho \"\$@\" >> \"{$folder}/setsid.log\"\nexec \"\$@\"\n");

        File::chmod("{$folder}/bin/setsid", 0755);

        $result = Process::env($this->environmentIn($folder))->run([
            'sh',
            "{$folder}/bin/journal-command-executor",
            '--detach',
            'segment-1',
            'sh',
            '-c',
            'exit 3',
        ]);

        $calls = $this->repliedCall($folder).$this->repliedCall($folder);

        $this->assertSame(3, $result->exitCode());
        $this->assertStringContainsString('segment-1 sh -c exit 3', File::get("{$folder}/setsid.log"));
        $this->assertStringContainsString('exitCode=3', $calls);
    }

    /**
     * Names a signals Redis in the folder and puts a socat on its path that does the line given.
     */
    private function nameSignalsRedis(string $folder, string $line): void
    {
        File::put("{$folder}/signals", "journal.test:6379\n");
        File::put("{$folder}/bin/socat", "#!/bin/sh\n{$line}\n");

        File::chmod("{$folder}/bin/socat", 0755);
    }

    /**
     * Runs a program through the script and waits for all its output.
     */
    private function execute(string $folder, string $program): ProcessResult
    {
        return Process::env($this->environmentIn($folder))->run(['journal-command-executor', 'segment-1', $program]);
    }

    /**
     * Makes the mock curl wait until the test lets it go, as a journal that answers late.
     */
    private function holdCurl(string $folder): void
    {
        File::put("{$folder}/bin/curl", "#!/bin/sh\ncat \"{$folder}/gate\" > /dev/null\n{ printf '%s ' \"\$@\"; cat; echo; } >> \"{$folder}/curl.log\"\n");

        $this->pipeCalls($folder);

        posix_mkfifo("{$folder}/gate", 0600);
    }

    /**
     * Lets the held mock curl send its next call, as a journal that answers late, and gives back that call.
     */
    private function repliedCall(string $folder): string
    {
        file_put_contents("{$folder}/gate", '');

        return (string) file_get_contents("{$folder}/curl.log");
    }
}
