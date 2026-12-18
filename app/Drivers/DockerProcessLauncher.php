<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\ExecStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\ProcessStartOptions;
use Illuminate\Container\Attributes\Config;
use Override;

/**
 * Runs background processes in the agent's container, each with its output in a file of the folder the journal shares
 * with that container.
 */
final readonly class DockerProcessLauncher implements ProcessLauncher
{
    /**
     * The program in every agent image that runs one process.
     */
    private const string PROGRAM = '/usr/local/bin/journal-process';

    /**
     * The program in every agent image that ends one process.
     */
    private const string STOP_PROGRAM = '/usr/local/bin/journal-process-stop';

    /**
     * The folder of the processes, in the shared folder.
     */
    private const string FOLDER = 'processes';

    /**
     * The same folder as the container sees it.
     */
    private const string FOLDER_IN_CONTAINER = Mount::DRIVER_STDIO_FOLDER.'/'.self::FOLDER;

    /**
     * How much of the end of a process's output is read, in bytes.
     */
    private const int OUTPUT_BYTES_LIMIT = 262144;

    public function __construct(
        private DockerService $docker,
        private FileEndReader $reader,
        #[Config('journal.accounts.driver_stdio_root')]
        private string $sharedRoot,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function refusalFor(string $actorId): Option
    {
        $hasContainer = $this->runningContainerOf($actorId)->isDefined();
        $refusal = __('core.engine.shell.process_refused.no_container');

        return Some::create($refusal)->filter(static fn (): bool => ! $hasContainer);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function start(ProcessStartOptions $start): bool
    {
        $command = [
            'setsid',
            '--wait',
            self::PROGRAM,
            $start->processId,
            self::FOLDER_IN_CONTAINER,
            $start->command,
        ];

        $environment = new EnvironmentVariableBag()->with(DriverStartOptions::TOKEN_VARIABLE, $start->token);
        $exec = ExecStart::inContainerFolder($command, $environment);

        return $this->run($start->actorId, $exec);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function outputOf(string $actorId, string $processId): Option
    {
        return $this->reader->read($this->outputFileOf($actorId, $processId), self::OUTPUT_BYTES_LIMIT);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stop(string $actorId, string $processId): void
    {
        $command = [
            self::STOP_PROGRAM,
            $processId,
            self::FOLDER_IN_CONTAINER,
        ];

        $this->run($actorId, ExecStart::inContainerFolder($command, new EnvironmentVariableBag()));
    }

    /**
     * Runs the command in the agent's container, and gives whether the container was there to run it.
     */
    private function run(string $actorId, ExecStart $exec): bool
    {
        foreach ($this->runningContainerOf($actorId) as $container) {
            $this->docker->runDetachedExec($this->docker->createExec($container->id, $exec));

            return true;
        }

        return false;
    }

    /**
     * The agent's container while it runs.
     *
     * @param  string  $actorId
     * @return Option<ContainerInspection>
     */
    private function runningContainerOf(string $actorId): Option
    {
        $name = new AgentContainer($actorId)->name();
        $container = Option::fromValue($this->docker->inspectNamed($name));

        return $container->filter(static fn (ContainerInspection $found): bool => $found->isRunning());
    }

    /**
     * The file of the process's output as the journal sees it.
     */
    private function outputFileOf(string $actorId, string $processId): string
    {
        $shared = new AgentContainer($actorId)->sharedFolderIn($this->sharedRoot);

        return "{$shared}/".self::FOLDER."/{$processId}.log";
    }
}
