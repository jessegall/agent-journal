<?php

declare(strict_types=1);

namespace Tests\Drivers;

use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Terminal\RunsContainerCommands;

/**
 * The sweep of an agent's container on a server, with real programs there and in a mock of the Docker of its project.
 */
#[TestSubject('app/Drivers/resources/journal-container-sweep.sh')]
final class ContainerSweepScriptTest extends EngineTestCase
{
    use RunsContainerCommands;

    /**
     * The folder with the bundle, the mock of Docker and the folder shared with the journal.
     */
    private string $folder;

    /**
     * What a command of the agent finds in its environment.
     *
     * @var array<string, string>
     */
    private array $environment;

    /**
     * What is left behind, told from the programs of other tests by its seconds.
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

        $this->folder = sys_get_temp_dir().'/container-sweep-'.Str::random(8);
        $this->environment = $this->containerEnvironmentIn($this->folder, "{$this->folder}/shared/processes");
        $this->commandLine = "sleep {$seconds}";

        $this->removeFilesOfMachine();

        $this->limitOrphansTo("{$this->folder}/bundle", $this->commandLine);
        $this->sweepRecentStartsIn("{$this->folder}/bundle");
        $this->nameTheContainerEnvironment();

        $this->beforeApplicationDestroyed(function (): void {
            $this->killCommands($this->commandLine);
            $this->killCommands("{$this->commandLine}0");

            File::deleteDirectory($this->folder);
        });
    }

    public function test_what_no_running_command_started_in_the_container_ends_and_is_written_down(): void
    {
        Process::run(['sh', '-c', "(env -i setsid {$this->commandLine} &)"]);

        $running = $this->start("{$this->commandLine}0");

        $this->awaitCommands($this->commandLine, 1);
        $this->awaitCommands("{$this->commandLine}0", 1);

        $this->sweep();

        $this->assertSame([], $this->runningCommands($this->commandLine));
        $this->assertTrue($running->running());
        $this->assertSame("agent-one|0:sleep\n", $this->ended());
        $this->assertDirectoryDoesNotExist("{$this->folder}/shared/processes/.sweep");
    }

    public function test_the_containers_the_agent_started_in_the_docker_of_its_project_are_swept_too(): void
    {
        $this->start('docker run -d x-web')->wait();
        $this->start("docker exec x-web sh -c '(env -i {$this->commandLine} &)'")->wait();
        $this->awaitCommands($this->commandLine, 1);

        // The container of the agent went down before the command could end, so nothing leads to what it left.
        File::cleanDirectory("{$this->folder}/shared/processes/commands");

        $socket = stream_socket_server("unix://{$this->folder}/docker.sock");
        $this->assertNotFalse($socket);

        // Only the look in the container of the project may find it here, where both are the same machine.
        File::append("{$this->folder}/bundle/lib/sweep-containers.sh", "print_commands_here() { echo all:999999; }\n");

        $this->sweep();

        $this->assertSame([], $this->runningCommands($this->commandLine));
        $this->assertSame("x-web|0:sleep\n", $this->ended());
    }

    public function test_a_sweep_that_still_runs_holds_back_the_next(): void
    {
        File::ensureDirectoryExists("{$this->folder}/shared/processes/.sweep");
        Process::run(['sh', '-c', "(env -i setsid {$this->commandLine} &)"]);
        $this->awaitCommands($this->commandLine, 1);

        $this->sweep();
        $this->assertCount(1, $this->runningCommands($this->commandLine));

        touch("{$this->folder}/shared/processes/.sweep", time() - 1200);
        $this->sweep();
        $this->assertSame([], $this->runningCommands($this->commandLine));
    }

    /**
     * Has every program that has none of the variables of a command count as one with another environment, as the main
     * program of the test's container is one of root.
     */
    private function nameTheContainerEnvironment(): void
    {
        File::append("{$this->folder}/bundle/lib/end-orphans.sh", <<<'SH'
            print_main_frame() { echo 1; }
            print_given_names() { echo DOCKER_CONTAINERS; }

            SH);
    }

    /**
     * Runs the line as a command of the agent.
     */
    private function start(string $line): InvokedProcess
    {
        $command = ['journal-command-executor', (string) Str::ulid(), 'sh', '-c', $line];

        return Process::env($this->environment)->start($command);
    }

    /**
     * Runs the sweep as the journal starts it in the container.
     */
    private function sweep(): void
    {
        $script = base_path('app/Drivers/resources/journal-container-sweep.sh');
        $environment = [...$this->environment, 'PROJECT_DOCKER' => "{$this->folder}/docker.sock"];

        Process::env($environment)->run(['sh', $script, "{$this->folder}/shared/processes", 'agent-one'])->throw();
    }

    /**
     * What the sweep wrote down for the journal.
     */
    private function ended(): string
    {
        return File::get("{$this->folder}/shared/processes/swept");
    }

    /**
     * Leaves in the bundle only what the image of an agent holds, without what looks after a user's machine.
     */
    private function removeFilesOfMachine(): void
    {
        $names = [
            'copy-state',
            'sweep-copies',
            'sweep-chats',
            'share-sessions',
            'left-ends',
            'temporary-folder',
            'sweep-temporary',
        ];

        foreach ($names as $name) {
            $this->assertTrue(File::delete("{$this->folder}/bundle/lib/{$name}.sh"));
        }
    }
}
