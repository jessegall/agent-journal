<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Override;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Terminal\CountsPrograms;
use Tests\Support\Terminal\RunsContainerCommands;

/**
 * The memory the programs of a command hold, here and in the containers it reached, read of real programs.
 */
#[TestSubject('resources/terminal/lib/command-memory.sh')]
final class CommandMemoryScriptTest extends EngineTestCase
{
    use CountsPrograms;
    use RunsContainerCommands;

    /**
     * The kilobytes the programs of the tests hold beside those of their own language.
     */
    private const int HELD = 60 * 1024;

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
     * The id of the command each test measures.
     */
    private string $commandId;

    /**
     * The id of the first program of that command.
     */
    private int $firstPid = 0;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->folder = sys_get_temp_dir().'/command-memory-'.Str::random(8);
        $this->environment = $this->containerEnvironmentIn($this->folder, "{$this->folder}/chat");
        $this->commandId = (string) Str::ulid();

        // What runs in the container of the mock is another user.
        File::chmod($this->folder, 0777);

        // Each program of a test leaves a file with its own id once it runs, by which it is awaited and ended.
        File::put("{$this->folder}/hold.php", <<<'PHP'
            <?php $held = str_repeat('a', 60 * 1024 ** 2); touch(__DIR__.'/ready.'.getmypid()); sleep(60);
            PHP);

        File::put("{$this->folder}/client", "#!/bin/sh\n: > \"\${0%/*}/ready.\$\$\"\nexec sleep 60\n");

        File::chmod("{$this->folder}/client", 0755);

        $this->beforeApplicationDestroyed(function (): void {
            foreach (File::glob("{$this->folder}/ready.*") as $file) {
                posix_kill((int) File::extension($file), SIGKILL);
            }

            File::deleteDirectory($this->folder);
        });
    }

    public function test_the_memory_of_all_programs_of_a_command_counts_together(): void
    {
        $this->start($this->commandId, "sh -c '{$this->holder()} & {$this->holder()} & wait'", 2);

        [$kilobytes, $state] = $this->memory();

        $this->assertGreaterThan(2 * self::HELD, $kilobytes);
        $this->assertLessThan(6 * self::HELD, $kilobytes);
        $this->assertSame('no', $state);
    }

    public function test_the_memory_it_holds_in_a_container_counts(): void
    {
        $this->start($this->commandId, "docker exec app {$this->holder()}");

        [$kilobytes, $state] = $this->memory();

        $this->assertGreaterThan(self::HELD, $kilobytes);
        $this->assertSame('no', $state);
    }

    #[TestWith(['dotnet', 'VBCSCompiler.dll'])]
    #[TestWith(['dotnet', 'MSBuild.dll /nodemode:1'])]
    #[TestWith(['mvnd', 'org.mvndaemon.mvnd.daemon.Server'])]
    #[TestWith(['gradlew', 'org.gradle.launcher.daemon.bootstrap.GradleDaemon'])]
    public function test_a_program_that_ran_already_and_works_for_the_command_counts(string $client, string $worker): void
    {
        // The tests may themselves run for a command of the journal, whose mark is not that of the worker.
        $this->runLine("exec env -u JOURNAL_SEGMENT {$this->holder()} {$worker}");

        $this->start($this->commandId, "{$this->folder}/client test");
        $this->assertLessThan(self::HELD, $this->memory()[0]);

        $this->commandId = (string) Str::ulid();

        $this->start($this->commandId, "{$this->clientNamed($client)} test");

        $this->assertGreaterThan(self::HELD, $this->memory()[0]);
    }

    public function test_a_worker_of_another_command_counts_for_that_one(): void
    {
        $this->start((string) Str::ulid(), "{$this->holder()} org.gradle.launcher.daemon.bootstrap.GradleDaemon");
        $this->start($this->commandId, "{$this->clientNamed('gradlew')} test");

        $this->assertLessThan(self::HELD, $this->memory()[0]);
    }

    #[TestWith(['docker build .', 'built'])]
    #[TestWith(['docker compose up', 'no'])]
    #[TestWith(['docker-compose build', 'built'])]
    #[TestWith(['docker exec app npm run build', 'no'])]
    #[TestWith(['docker buildx build --push .', 'built'])]
    #[TestWith(['docker compose -f one.yml up -d --build', 'built'])]
    public function test_an_image_that_docker_makes_is_a_part_that_is_not_measured(string $words, string $expected): void
    {
        $this->start($this->commandId, "sh -c '{$this->folder}/client; {$words}'");

        $this->assertSame($expected, $this->memory()[1]);
    }

    public function test_one_look_at_the_machine_serves_fourteen_commands(): void
    {
        $commands = [];

        foreach (range(1, 14) as $number) {
            $this->commandId = (string) Str::ulid();

            $this->start($this->commandId, "{$this->folder}/client");

            $commands[] = "{$this->commandId}:{$this->firstPid}";
        }

        $script = 'for one; do : > "$LOOKED/${one%:*}"; done
            for one; do sample_memory "$JOURNAL_COMMANDS_FOLDER" "${one%:*}" "${one#*:}" "$LOOKED/list" "$LOOKED/${one%:*}"
            done';

        $held = $this->sample($script, $commands)->throw()->output();
        $names = $this->startedIn($this->folder)->countBy('name');

        $this->assertMatchesRegularExpression('/^([1-9]\d* no\n){14}$/', $held);
        $this->assertSame(1, $names->get('ps', 0) / 2 + $names->get('head', 0), $names->toJson());
    }

    public function test_a_look_another_command_is_making_is_not_waited_for_or_made_again(): void
    {
        $this->start($this->commandId, "{$this->folder}/client");

        $script = 'mkdir -p "$LOOKED/list"; : > "$LOOKED/list/claim"; : > "$LOOKED/mine"
            sample_memory "$JOURNAL_COMMANDS_FOLDER" "${1%:*}" "${1#*:}" "$LOOKED/list" "$LOOKED/mine"';

        $sampled = $this->sample($script, ["{$this->commandId}:{$this->firstPid}"]);

        $this->assertSame(2, $sampled->exitCode(), $sampled->errorOutput());
        $this->assertSame([], $this->startedIn($this->folder)->whereIn('name', ['ps', 'head', 'jq'])->all());
    }

    /**
     * Runs the script with the library of the measure read, while the programs it starts are counted.
     *
     * @param  string  $script
     * @param  list<string>  $commands  each the id of a command and of its first program
     * @return ProcessResult
     */
    private function sample(string $script, array $commands): ProcessResult
    {
        File::ensureDirectoryExists("{$this->folder}/looked");

        File::put("{$this->folder}/started", '');

        $libraries = 'cd "$JOURNAL_BUNDLE/lib"; . ./end-programs.sh; . ./container-programs.sh; . ./command-times.sh
            . ./command-memory.sh; MEMORY_USER=$(id -u)
            ';

        $environment = [
            ...$this->environment,
            'PATH' => $this->countingPathIn($this->folder).':'.$this->environment['PATH'],
            'LOOKED' => "{$this->folder}/looked",
        ];

        return Process::env($environment)->run(['sh', '-c', $libraries.$script, 'sh', ...$commands]);
    }

    /**
     * The command line of a program that holds much memory.
     */
    private function holder(): string
    {
        return "php {$this->folder}/hold.php";
    }

    /**
     * The path of a program with the name that only waits.
     */
    private function clientNamed(string $name): string
    {
        File::ensureDirectoryExists("{$this->folder}/clients");
        File::put("{$this->folder}/clients/{$name}", "#!/bin/sh\n: > {$this->folder}/ready.\$\$\nsleep 60\n");
        File::chmod("{$this->folder}/clients/{$name}", 0755);

        return "{$this->folder}/clients/{$name}";
    }

    /**
     * Starts the command line as the command, and waits until its programs run.
     */
    private function start(string $commandId, string $commandLine, int $count = 1): void
    {
        $this->firstPid = $this->runLine("exec journal-command-executor {$commandId} {$commandLine}", $count);
    }

    /**
     * Runs the line until as many more programs say they run, and gives the id of its first one.
     */
    private function runLine(string $line, int $count = 1): int
    {
        $expected = count(File::glob("{$this->folder}/ready.*")) + $count;
        $running = Process::env($this->environment)->start($line);

        while (count(File::glob("{$this->folder}/ready.*")) < $expected) {
            Sleep::for(20)->milliseconds();
        }

        return (int) $running->id();
    }

    /**
     * The kilobytes the command holds now, and whether a part is missing.
     *
     * @return array{int, string}
     */
    private function memory(): array
    {
        $script = 'cd "$JOURNAL_BUNDLE/lib"; . ./end-programs.sh; . ./container-programs.sh; . ./command-times.sh
            . ./command-memory.sh; print_memory_of_command "$JOURNAL_COMMANDS_FOLDER" "$1" "$2"';

        $printed = Process::env($this->environment)
            ->run(['sh', '-c', $script, 'sh', $this->commandId, (string) $this->firstPid])
            ->throw()
            ->output();

        [$kilobytes, $state] = explode(' ', trim($printed));

        return [(int) $kilobytes, $state];
    }
}
