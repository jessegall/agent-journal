<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\DockerProcessLauncher;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;

/**
 * The script in the agent image that runs a process for DockerProcessLauncher, run for real beside the segment script.
 *
 * @see DockerProcessLauncher
 */
#[ScriptTest('app/Drivers/resources/journal-process.sh')]
final class ProcessScriptTest extends EngineTestCase
{
    use RunsAgentScripts;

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
        $this->assertSame("3\n", File::get("{$folder}/processes/process-1.code"));
        $this->assertStringContainsString('/shell-segments/process-1', $calls);
        $this->assertMatchesRegularExpression('/signal=stopped&exitCode=3&at=\d+/', $calls);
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
            'sh',
            base_path(self::SCRIPTS.'/journal-provider.sh'),
            "{$folder}/turn-1",
        ]);

        Process::run(['sh', base_path(self::SCRIPTS.'/journal-process-stop.sh'), 'turn', "{$folder}/processes"]);

        $this->assertFileExists("{$folder}/processes/turn.group");
        $this->assertFalse($running->running());
    }

    public function test_git_has_the_name_of_the_user_unless_the_repository_has_its_own(): void
    {
        $folder = $this->scriptFolder();
        $script = 'git init -q own; cd own; git config user.name; git config user.name Project; git config user.name';

        File::ensureDirectoryExists("{$folder}/turn-1");

        File::put("{$folder}/turn-1/argv.json", json_encode(['sh', '-c', $script], JSON_THROW_ON_ERROR));
        File::put("{$folder}/bin/journal-trust-folder", "#!/bin/sh\n");

        File::chmod("{$folder}/bin/journal-trust-folder", 0755);

        $ran = Process::path($folder)
            ->env([
                ...$this->environmentIn($folder),
                'HOME' => $folder,
                'JOURNAL_GIT_NAME' => 'Ada Lovelace',
                'JOURNAL_GIT_EMAIL' => 'ada@example.com',
            ])
            ->run(['sh', base_path(self::SCRIPTS.'/journal-provider.sh'), "{$folder}/turn-1"]);

        $this->assertSame("Ada Lovelace\nProject\n", $ran->output());
    }

    public function test_the_provider_keeps_command_arguments_as_written(): void
    {
        $folder = $this->scriptFolder();
        $arguments = ['spaces and "quotes"', "line\nbreak", '$(touch should-not-exist)', ''];

        File::ensureDirectoryExists("{$folder}/turn-1");
        File::put("{$folder}/turn-1/argv.json", json_encode(['printf', '%s\n', ...$arguments], JSON_THROW_ON_ERROR));
        File::put("{$folder}/bin/journal-trust-folder", "#!/bin/sh\n");
        File::chmod("{$folder}/bin/journal-trust-folder", 0755);

        $ran = Process::path($folder)->env($this->environmentIn($folder))
            ->run(['sh', base_path(self::SCRIPTS.'/journal-provider.sh'), "{$folder}/turn-1"]);

        $this->assertTrue($ran->successful());
        $this->assertSame(implode("\n", $arguments)."\n", $ran->output());
        $this->assertFileDoesNotExist("{$folder}/should-not-exist");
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
     * What the mock curl was sent, once the background sender sent the end of the segment.
     */
    private function callsOnceStopped(string $folder): string
    {
        $calls = '';

        while (! str_contains($calls, 'signal=stopped')) {
            $calls .= (string) file_get_contents("{$folder}/curl.log");
        }

        return $calls;
    }
}
