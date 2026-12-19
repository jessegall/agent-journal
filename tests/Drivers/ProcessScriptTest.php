<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\DockerProcessLauncher;
use App\Engine\Testing\Attributes\ScriptTest;
use App\Engine\Testing\EngineTestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * The script in the agent image that runs a process for DockerProcessLauncher, run for real beside the segment script.
 *
 * @see DockerProcessLauncher
 */
#[ScriptTest('app/Drivers/resources/journal-process.sh')]
final class ProcessScriptTest extends EngineTestCase
{
    /**
     * The scripts.
     */
    private const string SCRIPTS = 'app/Drivers/resources';

    /**
     * The printed.
     */
    private const string PRINTED = "out\nwrong\n";

    public function test_a_process_keeps_its_output_and_its_group_and_reports_its_end(): void
    {
        $folder = $this->scriptFolder();

        $this->pipeCalls($folder);

        $this->runCommand($folder, 'echo out; echo wrong >&2; exit 3');

        $calls = $this->callsOnceStopped($folder);

        $this->assertSame(self::PRINTED, File::get("{$folder}/processes/process-1.log"));
        $this->assertMatchesRegularExpression('/^\d+\n$/', File::get("{$folder}/processes/process-1.group"));
        $this->assertStringContainsString('/shell-segments/process-1', $calls);
        $this->assertMatchesRegularExpression('/\{"signal":"stopped","exitCode":3,"at":\d+\}/', $calls);
    }

    public function test_a_segment_runs_at_once_while_the_journal_is_slow_and_its_start_comes_before_its_end(): void
    {
        $folder = $this->scriptFolder();

        File::put("{$folder}/bin/curl", "#!/bin/sh\ncat \"{$folder}/gate\" > /dev/null\n{ printf '%s ' \"\$@\"; cat; echo; } >> \"{$folder}/curl.log\"\n");

        $this->pipeCalls($folder);

        posix_mkfifo("{$folder}/gate", 0600);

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
        $this->assertLessThan(strpos($calls, '"stopped"'), strpos($calls, '"started"'));
    }

    public function test_a_detached_segment_runs_in_a_session_of_its_own_and_still_reports_its_end(): void
    {
        $folder = $this->scriptFolder();

        File::put("{$folder}/bin/curl", "#!/bin/sh\ncat \"{$folder}/gate\" > /dev/null\n{ printf '%s ' \"\$@\"; cat; echo; } >> \"{$folder}/curl.log\"\n");
        File::put("{$folder}/bin/setsid", "#!/bin/sh\necho \"\$@\" >> \"{$folder}/setsid.log\"\nexec \"\$@\"\n");

        File::chmod("{$folder}/bin/setsid", 0755);

        $this->pipeCalls($folder);

        posix_mkfifo("{$folder}/gate", 0600);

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
        $this->assertStringContainsString('"exitCode":3', $calls);
    }

    public function test_a_stop_ends_the_process_and_what_it_started(): void
    {
        $folder = $this->scriptFolder();
        $script = base_path(self::SCRIPTS.'/journal-process.sh');

        $running = Process::env($this->environmentIn($folder))->start([
            'setsid',
            '--wait',
            'sh',
            $script,
            'process-1',
            "{$folder}/processes",
            'sleep 60 & sleep 60',
        ]);

        Process::run(['sh', base_path(self::SCRIPTS.'/journal-process-stop.sh'), 'process-1', "{$folder}/processes"]);

        $group = trim(File::get("{$folder}/processes/process-1.group"));

        $this->assertFalse($running->running());
        $this->assertTrue(Process::run(['sh', '-c', "kill -s 0 -- -{$group}"])->failed());
    }

    public function test_a_stop_ends_the_program_of_a_turn(): void
    {
        $folder = $this->scriptFolder();

        File::ensureDirectoryExists("{$folder}/turn-1");

        File::put("{$folder}/turn-1/argv.json", '["sh", "-c", "sleep 60 & sleep 60"]');
        File::put("{$folder}/bin/journal-trust-folder", "#!/bin/sh\n");

        File::chmod("{$folder}/bin/journal-trust-folder", 0755);

        $running = Process::env($this->environmentIn($folder))->start([
            'setsid',
            '--wait',
            'bash',
            base_path(self::SCRIPTS.'/journal-provider.sh'),
            "{$folder}/turn-1",
        ]);

        Process::run(['sh', base_path(self::SCRIPTS.'/journal-process-stop.sh'), 'turn', "{$folder}/processes"]);

        $this->assertFileExists("{$folder}/processes/turn.group");
        $this->assertFalse($running->running());
    }

    /**
     * A folder with the segment script on its path, an origin, and a curl that writes down its calls.
     */
    private function scriptFolder(): string
    {
        $folder = sys_get_temp_dir().'/process-script-'.Str::random(8);

        File::ensureDirectoryExists("{$folder}/bin");

        File::put("{$folder}/origin", "http://journal.test\n");
        File::put("{$folder}/bin/curl", "#!/bin/sh\n{ printf '%s ' \"\$@\"; cat; echo; } >> \"{$folder}/curl.log\"\n");

        File::copy(base_path(self::SCRIPTS.'/journal-command-executor.sh'), "{$folder}/bin/journal-command-executor");

        File::chmod("{$folder}/bin/curl", 0755);
        File::chmod("{$folder}/bin/journal-command-executor", 0755);

        $this->beforeApplicationDestroyed(static fn () => File::deleteDirectory($folder));

        return $folder;
    }

    /**
     * @param  string  $folder
     * @param  string  $command
     * @return void
     */
    private function runCommand(string $folder, string $command): void
    {
        Process::env($this->environmentIn($folder))->run([
            'sh',
            base_path(self::SCRIPTS.'/journal-process.sh'),
            'process-1',
            "{$folder}/processes",
            $command,
        ]);
    }

    /**
     * What the scripts find in an agent's container.
     *
     * @param  string  $folder
     * @return array<string, string>
     */
    private function environmentIn(string $folder): array
    {
        return [
            'PATH' => "{$folder}/bin:".getenv('PATH'),
            'JOURNAL_ORIGIN_FILE' => "{$folder}/origin",
            'JOURNAL_TOKEN' => 'the-token',
        ];
    }

    /**
     * What the mock curl was sent, once the background sender sent the end of the segment.
     */
    private function callsOnceStopped(string $folder): string
    {
        $calls = '';

        while (! str_contains($calls, '"stopped"')) {
            $calls .= (string) file_get_contents("{$folder}/curl.log");
        }

        return $calls;
    }

    /**
     * Lets the held mock curl send its next call, as a journal that answers late, and gives back that call.
     */
    private function repliedCall(string $folder): string
    {
        file_put_contents("{$folder}/gate", '');

        return (string) file_get_contents("{$folder}/curl.log");
    }

    /**
     * Makes the mock curl write its calls into a pipe, so reading them waits for each call as it comes, never a time.
     */
    private function pipeCalls(string $folder): void
    {
        posix_mkfifo("{$folder}/curl.log", 0600);
    }
}
