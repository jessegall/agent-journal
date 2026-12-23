<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\ScriptTest;
use Tests\Support\EngineTestCase;
use Tests\Support\Terminal\RunsContainerCommands;

/**
 * The processor time a command used on a machine without ps and in the containers it reached, read of real programs.
 */
#[ScriptTest('resources/terminal/lib/command-times.sh')]
final class CommandTimesScriptTest extends EngineTestCase
{
    use RunsContainerCommands;

    /**
     * What uses the processor for a moment before the program that only waits.
     */
    private const string WORK = 'timeout 0.3 yes > /dev/null';

    /**
     * The folder with the bundle, the stand-in for Docker and the chat.
     */
    private string $folder;

    /**
     * What a command of the chat finds in its environment.
     *
     * @var array<string, string>
     */
    private array $environment;

    /**
     * The id of the command each test runs.
     */
    private string $commandId;

    /**
     * The program that waits, told from those of other tests by its seconds.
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

        $this->folder = sys_get_temp_dir().'/command-times-'.Str::random(8);
        $this->environment = $this->containerEnvironmentIn($this->folder, "{$this->folder}/chat");
        $this->commandId = (string) Str::ulid();
        $this->commandLine = "sleep {$seconds}";

        $this->beforeApplicationDestroyed(function (): void {
            $this->killCommands($this->commandLine);

            File::deleteDirectory($this->folder);
        });
    }

    public function test_the_time_of_a_command_rises_while_it_works_and_stands_still_while_it_waits(): void
    {
        $this->start("sh -c '".self::WORK."; exec {$this->commandLine}'");
        $this->awaitCommands($this->commandLine, 1);

        $used = $this->usedTime();

        $this->assertGreaterThan(10, (int) $used->output());
        $this->assertSame($used->output(), $this->usedTime()->output());
    }

    public function test_the_time_a_command_used_in_a_container_counts_and_that_of_its_client_does_not(): void
    {
        $this->start("docker exec app {$this->commandLine}");
        $this->awaitCommands($this->commandLine, 1);

        $idle = $this->usedTime();

        $this->start("docker exec app sh -c '".self::WORK."; exec {$this->commandLine}'");
        $this->awaitCommands($this->commandLine, 2);

        $this->assertTrue($idle->successful());
        $this->assertLessThan(10, (int) $idle->output());
        $this->assertGreaterThan(10, (int) $this->usedTime()->output() - (int) $idle->output());
    }

    public function test_the_time_of_a_command_that_has_its_work_done_elsewhere_is_unknown(): void
    {
        File::copy('/bin/sleep', "{$this->folder}/psql");
        File::chmod("{$this->folder}/psql", 0755);

        $line = "{$this->folder}/psql 60";

        $this->start($line);
        $this->awaitCommands($line, 1);

        $this->assertTrue($this->usedTime()->failed());

        $this->killCommands($line);
    }

    /**
     * Starts the program as part of the command.
     */
    private function start(string $commandLine): InvokedProcess
    {
        return Process::env($this->environment)
            ->start("exec journal-command-executor {$this->commandId} {$commandLine}");
    }

    /**
     * How much the command used so far, in hundredths of a second.
     */
    private function usedTime(): ProcessResult
    {
        return Process::env($this->environment)->run([
            'sh',
            '-c',
            'cd "$JOURNAL_BUNDLE/lib"; . ./end-programs.sh; . ./container-programs.sh; . ./command-times.sh
            print_used_by_command "$JOURNAL_COMMANDS_FOLDER" "$1"',
            'sh',
            $this->commandId,
        ]);
    }
}
