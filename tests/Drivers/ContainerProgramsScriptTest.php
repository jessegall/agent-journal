<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Terminal\RunsContainerCommands;

/**
 * The end of what a command started in a container, run for real through the stop script of the agent image, beside
 * programs of that container the journal did not start.
 */
#[TestSubject('resources/terminal/lib/container-programs.sh')]
final class ContainerProgramsScriptTest extends EngineTestCase
{
    use RunsContainerCommands;

    /**
     * The folder with the bundle, the mock of Docker and the chat.
     */
    private string $folder;

    /**
     * What a command of the chat finds in its environment.
     *
     * @var array<string, string>
     */
    private array $environment;

    /**
     * The id of the part each test stops.
     */
    private string $segmentId;

    /**
     * The program the part runs in the container, told from those of other tests by its seconds.
     */
    private string $commandLine;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $seconds = random_int(100_000, 999_999);

        $this->folder = sys_get_temp_dir().'/container-programs-'.Str::random(8);
        $this->environment = $this->containerEnvironmentIn($this->folder, "{$this->folder}/chat");
        $this->segmentId = (string) Str::ulid();
        $this->commandLine = "sleep {$seconds}";

        $this->beforeApplicationDestroyed(function (): void {
            $this->killCommands($this->commandLine);
            $this->killCommands("{$this->commandLine}0");

            File::deleteDirectory($this->folder);
        });
    }

    public function test_a_stop_ends_what_the_command_runs_in_a_container_and_nothing_else_there(): void
    {
        $line = "{$this->commandLine} & setsid {$this->commandLine} & env -i {$this->commandLine}";

        Process::env($this->environment)->start("docker exec app {$this->commandLine}0");

        $command = $this->start("docker exec app sh -c '{$line}'");

        $this->awaitCommands($this->commandLine, 3);
        $this->awaitCommands("{$this->commandLine}0", 1);

        $this->assertTrue($this->stop()->successful());

        $this->assertFalse($command->running());
        $this->assertSame([], $this->runningCommands($this->commandLine));
        $this->assertCount(1, $this->runningCommands("{$this->commandLine}0"));
        $this->assertSame("143\n", File::get("{$this->folder}/chat/{$this->segmentId}.code"));
        $this->assertSame([], $this->records());
    }

    public function test_nothing_a_command_started_in_a_container_stays_whatever_it_is(): void
    {
        $agent = "{$this->folder}/claude";
        $part = (string) Str::ulid();

        // An agent, a command of it, and a program that lost its mark and its parent.
        File::put($agent, "#!/bin/sh\ntrap '' TERM\n{$this->commandLine}\n");
        File::chmod($agent, 0755);
        File::put("{$this->folder}/tests.sh", <<<SH
            {$agent} &
            setsid {$this->folder}/bundle/bin/journal-command-executor {$part} {$this->commandLine} &
            (env -i {$this->commandLine} &)
            JOURNAL_SEGMENT={$this->segmentId} {$this->commandLine}
            SH);

        $this->start("docker exec app sh {$this->folder}/tests.sh");
        $this->awaitCommands($this->commandLine, 4);

        $this->assertTrue($this->stop()->successful());
        $this->assertSame([], $this->runningCommands($this->commandLine));
        $this->assertSame([], $this->runningCommands("/bin/sh {$agent}"));
    }

    public function test_what_a_killed_client_left_in_a_container_ends_with_the_stop(): void
    {
        $command = $this->start("docker exec app {$this->commandLine}");

        $this->awaitCommands($this->commandLine, 1);
        $this->killCommands("/bin/sh {$this->folder}/machine/docker exec -e JOURNAL_SEGMENT app {$this->commandLine}");

        $command->wait();

        $this->assertCount(1, $this->runningCommands($this->commandLine));
        $this->assertTrue($this->stop()->successful());
        $this->assertSame([], $this->runningCommands($this->commandLine));
    }

    /**
     * @param  string  $file  the file that keeps the mock of Docker from saying what runs in its container
     */
    #[TestWith(['docker-down'])]
    #[TestWith(['docker-blind'])]
    public function test_a_stop_is_not_done_while_nobody_can_say_what_runs_in_the_container(string $file): void
    {
        $this->start("docker exec app {$this->commandLine}");
        $this->awaitCommands($this->commandLine, 1);

        File::put("{$this->folder}/{$file}", '');

        $this->assertTrue($this->stop()->failed());
        $this->assertFileDoesNotExist("{$this->folder}/chat/{$this->segmentId}.code");
        $this->assertCount(1, $this->records());

        File::delete("{$this->folder}/{$file}");

        $this->assertTrue($this->stop()->successful());
        $this->assertSame([], $this->runningCommands($this->commandLine));
        $this->assertFileExists("{$this->folder}/chat/{$this->segmentId}.code");
    }

    public function test_a_command_that_still_runs_after_its_stop_is_kept_as_one_until_it_is_gone(): void
    {
        $files = "{$this->folder}/chat/{$this->segmentId}";

        // Stands for a container that says whether something of the command is left there.
        File::put("{$this->folder}/container", "cat > /dev/null; echo journal-left=yes\n");
        File::put(
            "{$this->folder}/chat/commands/{$this->segmentId}.1",
            "shell\n/\n--\nsh\n{$this->folder}/container\n",
        );

        $this->assertTrue($this->stop()->failed());
        $this->assertSame("running\n", File::get("{$files}.left"));
        $this->assertFileDoesNotExist("{$files}.code");

        File::put("{$this->folder}/container", "cat > /dev/null; echo journal-left=no\n");

        $this->assertTrue($this->stop()->successful());
        $this->assertFileDoesNotExist("{$files}.left");
        $this->assertSame("143\n", File::get("{$files}.code"));
    }

    public function test_a_container_that_is_gone_holds_nothing_of_the_command(): void
    {
        $this->start('docker exec gone true')->wait();

        $this->assertCount(1, $this->records());
        $this->assertTrue($this->stop()->successful());
        $this->assertSame([], $this->records());
    }

    public function test_a_container_the_command_waited_for_stops_and_one_it_left_on_purpose_stays(): void
    {
        $this->start("sh -c 'docker run -d app; exec docker run app'");

        while (count(File::files("{$this->folder}/containers")) < 2) {
            Sleep::for(20)->milliseconds();
        }

        $this->assertTrue($this->stop()->successful());

        $containers = implode('', array_map(File::get(...), File::glob("{$this->folder}/containers/*")));

        $this->assertStringContainsString("state=running\nattached=false\n", $containers);
        $this->assertStringContainsString("state=exited\nattached=true\n", $containers);
    }

    public function test_the_time_used_in_a_container_is_known_only_while_docker_replies(): void
    {
        $this->start("docker exec app {$this->commandLine}");
        $this->awaitCommands($this->commandLine, 1);

        $this->assertTrue($this->usedInContainers()->successful());

        foreach (['docker-down', 'docker-blind'] as $file) {
            File::put("{$this->folder}/{$file}", '');
            $this->assertTrue($this->usedInContainers()->failed());
            File::delete("{$this->folder}/{$file}");
        }
    }

    public function test_the_time_of_a_container_the_command_runs_is_unknown_until_docker_started_it(): void
    {
        $this->start('docker run app');

        while (File::files("{$this->folder}/containers") === []) {
            Sleep::for(20)->milliseconds();
        }

        // How much it used may still be nothing on a fast machine: what counts is that it is known.
        $known = $this->usedInContainers();

        $this->assertTrue($known->successful(), $known->errorOutput());
        $this->assertMatchesRegularExpression('/^\d+$/', trim($known->output()));

        File::cleanDirectory("{$this->folder}/containers");

        $this->assertTrue($this->usedInContainers()->failed());
    }

    /**
     * How much the part used in containers so far, in hundredths of a second.
     */
    private function usedInContainers(): ProcessResult
    {
        return Process::env($this->environment)->run([
            'sh',
            '-c',
            '. "$JOURNAL_BUNDLE/lib/container-programs.sh"; used_in_containers "$JOURNAL_COMMANDS_FOLDER" "$1"',
            'sh',
            $this->segmentId,
        ]);
    }

    /**
     * Starts the command as the part of a shell line of the agent.
     */
    private function start(string $command): InvokedProcess
    {
        return Process::env($this->environment)->start("exec journal-command-executor {$this->segmentId} {$command}");
    }

    /**
     * Stops the part with the script of the agent image.
     */
    private function stop(): ProcessResult
    {
        $script = base_path('app/Drivers/resources/journal-process-stop.sh');

        return Process::env($this->environment)
            ->run(['sh', $script, '--part', $this->segmentId, "{$this->folder}/chat"]);
    }

    /**
     * The records of the containers the part reached.
     *
     * @return list<string>
     */
    private function records(): array
    {
        return array_values(File::glob("{$this->folder}/chat/commands/{$this->segmentId}.*"));
    }
}
