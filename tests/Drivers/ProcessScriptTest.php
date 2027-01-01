<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Drivers\DockerProcessLauncher;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Terminal\RunsContainerCommands;

/**
 * The script in the agent image that runs a process for DockerProcessLauncher, run for real beside the segment script.
 *
 * @see DockerProcessLauncher
 */
#[TestSubject('app/Drivers/resources/journal-process.sh')]
final class ProcessScriptTest extends EngineTestCase
{
    use RunsAgentScripts;
    use RunsContainerCommands;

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

        $this->stop($folder, 'process-1');

        $group = trim(File::get("{$folder}/processes/process-1.group"));

        $this->assertFalse($running->running());
        $this->assertTrue(Process::run(['sh', '-c', "kill -s 0 -- -{$group}"])->failed());
    }

    public function test_a_stop_ends_what_let_go_of_the_process_and_its_end_is_reported_with_its_code(): void
    {
        $folder = $this->scriptFolder();
        $processId = (string) Str::ulid();
        $script = base_path(self::SCRIPTS.'/journal-process.sh');
        $command = 'setsid sleep 60 & echo $! > left; setsid --wait sleep 60';

        $this->pipeCalls($folder);

        $running = Process::path($folder)
            ->env($this->environmentIn($folder))
            ->start(['setsid', '--wait', 'sh', $script, $processId, "{$folder}/processes", $command]);

        while (! File::exists("{$folder}/left")) {
            Sleep::for(20)->milliseconds();
        }

        $this->stop($folder, $processId);

        $this->assertSame(143, $running->wait()->exitCode());
        $this->assertFalse(posix_kill((int) File::get("{$folder}/left"), 0));
        $this->assertSame("143\n", File::get("{$folder}/processes/{$processId}.code"));
        $this->assertFileDoesNotExist("{$folder}/processes/{$processId}.left");

        $this->assertMatchesRegularExpression('/signal=stopped&exitCode=143&at=\d+/', $this->callsOnceStopped($folder));
    }

    public function test_the_processor_time_and_the_memory_of_a_process_are_kept_while_it_runs(): void
    {
        $folder = $this->scriptFolder();
        $processId = (string) Str::ulid();
        $file = "{$folder}/processes/{$processId}.used";
        $script = base_path(self::SCRIPTS.'/journal-process.sh');

        $commandLine = 'timeout 0.3 yes > /dev/null; sleep 60';

        Process::path($folder)
            ->env([...$this->environmentIn($folder), 'JOURNAL_TIMES_SECONDS' => '0.1'])
            ->start(['setsid', '--wait', 'sh', $script, $processId, "{$folder}/processes", $commandLine]);

        while ((int) @file_get_contents($file) < 10) {
            Sleep::for(20)->milliseconds();
        }

        $this->assertMatchesRegularExpression('/^\d+\n$/', File::get($file));

        while (! File::exists("{$folder}/processes/{$processId}.memory")) {
            Sleep::for(20)->milliseconds();
        }

        $this->assertMatchesRegularExpression('/^\d+ no\n$/', File::get("{$folder}/processes/{$processId}.memory"));

        $this->stop($folder, $processId);
    }

    public function test_a_process_that_ends_leaves_nothing_running_that_lost_its_mark_and_its_parent(): void
    {
        $folder = $this->scriptFolder();
        $commandLine = 'sleep '.random_int(100_000, 999_999);

        $this->limitOrphansTo($folder, $commandLine);

        $this->runCommand($folder, "trap '' TERM; (env -i {$commandLine} &)");

        $left = $this->runningCommands($commandLine);

        $this->killCommands($commandLine);

        $this->assertSame([], $left);
        $this->assertSame("0\n", File::get("{$folder}/processes/process-1.code"));
    }

    public function test_a_process_that_ends_by_itself_leaves_nothing_running(): void
    {
        $folder = $this->scriptFolder();

        Process::path($folder)->env($this->environmentIn($folder))->run([
            'setsid',
            '--wait',
            'sh',
            base_path(self::SCRIPTS.'/journal-process.sh'),
            (string) Str::ulid(),
            "{$folder}/processes",
            'setsid sleep 60 > /dev/null 2>&1 & echo $! > left',
        ]);

        $this->assertFalse(posix_kill((int) File::get("{$folder}/left"), 0));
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

        $this->stop($folder, 'turn');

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

    public function test_git_goes_through_the_journal_for_each_connected_server_and_for_no_other(): void
    {
        $folder = $this->scriptFolder();
        $servers = ['git.example.com:3000 gitlab.com', 'gitlab.com', ''];

        File::ensureDirectoryExists("{$folder}/turn-1");

        $command = json_encode(['sh', '-c', 'cat "$HOME/.gitconfig"'], JSON_THROW_ON_ERROR);

        File::put("{$folder}/turn-1/argv.json", $command);
        File::put("{$folder}/.gitconfig", "[user]\n\tname = Ada\n");
        File::put("{$folder}/bin/journal-trust-folder", "#!/bin/sh\n");

        File::chmod("{$folder}/bin/journal-trust-folder", 0755);

        $written = array_map(fn (string $connected): string => Process::path($folder)
            ->env([
                ...$this->environmentIn($folder),
                'HOME' => $folder,
                'JOURNAL_GIT_SERVERS' => $connected,
            ])
            ->run(['sh', base_path(self::SCRIPTS.'/journal-provider.sh'), "{$folder}/turn-1"])
            ->output(), $servers);

        $this->assertStringContainsString('git/server/git.example.com:3000/', $written[0]);
        $this->assertStringContainsString('insteadOf = https://git.example.com:3000/', $written[0]);
        $this->assertStringContainsString('insteadOf = git@git.example.com:', $written[0]);
        $this->assertStringContainsString('insteadOf = ssh://git@git.example.com/', $written[0]);
        $this->assertStringNotContainsString('git.example.com', $written[1]);
        $this->assertStringContainsString('insteadOf = https://gitlab.com/', $written[1]);
        $this->assertStringNotContainsString('insteadOf', $written[2]);
        $this->assertStringContainsString('name = Ada', $written[2]);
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

    public function test_an_images_provider_runs_the_program_with_the_sign_in_lent_beside_its_command_line(): void
    {
        $folder = $this->scriptFolder();
        $turn = "{$folder}/turn-1";
        $script = base_path('app/Drivers/scripts/journal-provider-sign-in.sh');
        $command = ['sh', "{$turn}/journal-provider-sign-in.sh", $turn, 'sh', '-c', 'cat "$HOME/auth.json"'];

        File::ensureDirectoryExists("{$folder}/memory");
        File::ensureDirectoryExists($turn);

        File::copy($script, "{$turn}/journal-provider-sign-in.sh");

        File::put("{$turn}/argv.json", json_encode($command, JSON_THROW_ON_ERROR));
        File::put("{$turn}/sign-in.json", '{"lent":true}');
        File::put("{$turn}/sign-in-at", "{$folder}/auth.json");

        $this->addCommand($folder, 'journal-trust-folder', '');

        $environment = [
            ...$this->environmentIn($folder),
            'HOME' => $folder,
            'JOURNAL_SIGN_IN_FOLDER' => "{$folder}/memory",
        ];
        $ran = Process::path($folder)->env($environment)
            ->run(['sh', base_path(self::SCRIPTS.'/journal-provider.sh'), $turn]);

        $this->assertSame('{"lent":true}', $ran->output());
        $this->assertSame([], File::files("{$folder}/memory", hidden: true));
    }

    /**
     * Stops the process, or the program of a turn, with the script of the image.
     */
    private function stop(string $folder, string $name): void
    {
        $script = base_path(self::SCRIPTS.'/journal-process-stop.sh');

        Process::env($this->environmentIn($folder))->run(['sh', $script, $name, "{$folder}/processes"]);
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
