<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Carbon\CarbonInterface;
use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Terminal\RunsContainerCommands;

/**
 * What a command left in a container without its mark, run for real: started with an empty environment, deaf to the
 * request to end and without its parent.
 */
#[TestSubject('resources/terminal/lib/end-orphans.sh')]
final class EndOrphansScriptTest extends EngineTestCase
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
     * The id of the command that ends.
     */
    private string $commandId;

    /**
     * What it leaves in the container, told from the programs of other tests by its seconds.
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

        $this->folder = sys_get_temp_dir().'/end-orphans-'.Str::random(8);
        $this->environment = $this->containerEnvironmentIn($this->folder, "{$this->folder}/chat");
        $this->commandId = (string) Str::ulid();
        $this->commandLine = "sleep {$seconds}";

        $this->limitOrphansTo("{$this->folder}/bundle", $this->commandLine);

        $this->beforeApplicationDestroyed(function (): void {
            $this->killCommands($this->commandLine);
            $this->killCommands("{$this->commandLine}1");

            File::deleteDirectory($this->folder);
        });
    }

    public function test_a_program_without_its_mark_and_its_parent_ends_with_the_command_and_a_neighbour_stays(): void
    {
        $this->start($this->commandId, "trap '' TERM; (env -i {$this->commandLine} &)")->wait();
        $this->awaitCommands($this->commandLine, 1);

        // A command that came to the container after the program had started.
        $neighbourId = (string) Str::ulid();
        $neighbour = $this->start($neighbourId, "exec {$this->commandLine}1");

        $this->awaitCommands("{$this->commandLine}1", 1);
        $this->dateRecordsOf($neighbourId, now()->addMinute());

        $this->assertTrue($this->end($this->commandId)->successful());
        $this->assertSame([], $this->runningCommands($this->commandLine));
        $this->assertTrue($neighbour->running());
        $this->assertSame([], $this->recordsOf($this->commandId));
    }

    public function test_what_two_commands_can_have_started_stays_until_the_last_of_them_ends(): void
    {
        $longId = (string) Str::ulid();
        $long = $this->start($longId, "exec {$this->commandLine}1");

        $this->awaitCommands("{$this->commandLine}1", 1);

        $this->start($this->commandId, "(env -i {$this->commandLine} &)")->wait();
        $this->awaitCommands($this->commandLine, 1);

        $this->assertTrue($this->end($this->commandId)->successful());
        $this->assertCount(1, $this->runningCommands($this->commandLine));

        $this->killCommands("{$this->commandLine}1");
        $long->wait();

        $this->assertTrue($this->end($longId)->successful());
        $this->assertSame([], $this->runningCommands($this->commandLine));
    }

    public function test_a_program_from_before_the_command_stays(): void
    {
        $this->start($this->commandId, "(env -i {$this->commandLine} &)")->wait();
        $this->awaitCommands($this->commandLine, 1);

        // The command came to the container after the program had started.
        $this->dateRecordsOf($this->commandId, now()->addMinute());

        $this->assertTrue($this->end($this->commandId)->successful());
        $this->assertCount(1, $this->runningCommands($this->commandLine));
    }

    public function test_a_program_with_the_environment_of_the_container_ends_only_where_an_agent_started_it(): void
    {
        // One in a session of its own may be of the main program, such as a browser.
        $unmarked = 'env -u JOURNAL_SEGMENT';
        $line = "({$unmarked} {$this->commandLine} &); ({$unmarked} setsid {$this->commandLine}1 &)";

        $this->start($this->commandId, $line)->wait();
        $this->awaitCommands($this->commandLine, 1);
        $this->awaitCommands("{$this->commandLine}1", 1);

        $this->assertTrue($this->end($this->commandId)->successful());
        $this->assertCount(1, $this->runningCommands($this->commandLine));

        // The same in a container with the label of the command that started it.
        $this->environment['DOCKER_OWNER'] = (string) Str::ulid();

        $this->start($this->commandId, 'true')->wait();
        $this->dateRecordsOf($this->commandId, now()->subMinute());

        $this->assertTrue($this->end($this->commandId)->successful());
        $this->assertSame([], $this->runningCommands($this->commandLine));
        $this->assertCount(1, $this->runningCommands("{$this->commandLine}1"));
    }

    public function test_what_lost_its_parent_stays_where_a_postgres_is_the_main_program(): void
    {
        File::append("{$this->folder}/bundle/lib/end-programs.sh", <<<'SH'

            cat() {
                [ "$*" != /proc/1/comm ] || { echo postgres; return; }
                command cat "$@"
            }

            SH);

        $line = "(env -i {$this->commandLine} &); ({$this->commandLine}1 &)";

        $this->start($this->commandId, $line)->wait();
        $this->awaitCommands($this->commandLine, 1);
        $this->awaitCommands("{$this->commandLine}1", 1);

        $this->assertTrue($this->end($this->commandId)->successful());
        $this->assertCount(1, $this->runningCommands($this->commandLine));
        $this->assertCount(1, $this->runningCommands("{$this->commandLine}1"));
        $this->assertSame([], $this->recordsOf($this->commandId));
    }

    /**
     * Runs the line in the container as a command of the chat.
     */
    private function start(string $commandId, string $line): InvokedProcess
    {
        $command = ['journal-command-executor', $commandId, 'docker', 'exec', 'app', 'sh', '-c', $line];

        return Process::env($this->environment)->start($command);
    }

    /**
     * Ends what the command left in containers, as the program that waits for it does.
     */
    private function end(string $commandId): ProcessResult
    {
        $script = <<<'SH'
            . "$JOURNAL_BUNDLE/lib/container-programs.sh"
            end_in_containers "$JOURNAL_COMMANDS_FOLDER" "$1"
            SH;

        return Process::env($this->environment)->run(['sh', '-c', $script, 'sh', $commandId]);
    }

    /**
     * The records of the containers the command reached.
     *
     * @return list<string>
     */
    private function recordsOf(string $commandId): array
    {
        return array_values(File::glob("{$this->folder}/chat/commands/{$commandId}.*"));
    }

    /**
     * Has the command have come to its containers at that time.
     */
    private function dateRecordsOf(string $commandId, CarbonInterface $at): void
    {
        foreach ($this->recordsOf($commandId) as $record) {
            touch($record, $at->getTimestamp());
        }
    }
}
