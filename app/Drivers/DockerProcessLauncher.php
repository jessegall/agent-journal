<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\ExecStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\AgentContainer;
use App\Engine\Drivers\DriverStartOptions;
use App\Engine\Files\JournalFilesystem;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\UsedMemoryData;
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
     * The script in every agent image that runs one process.
     */
    private const string EXECUTABLE = '/usr/local/bin/journal-process';

    /**
     * The script in every agent image that ends one process.
     */
    private const string STOP_EXECUTABLE = '/usr/local/bin/journal-process-stop';

    /**
     * The option of that script for a part of a shell line of the agent, in place of a process.
     */
    private const string SEGMENT_OPTION = '--part';

    /**
     * The folder of the processes as the container sees it.
     */
    private const string FOLDER_IN_CONTAINER = Mount::DRIVER_STDIO_FOLDER.'/'.AgentContainer::PROCESSES;

    /**
     * How much of the end of a process's output is read, in bytes.
     */
    private const int OUTPUT_BYTES_LIMIT = 262144;

    /**
     * The most a file with an exit code holds.
     */
    private const int CODE_BYTES_LIMIT = 16;

    /**
     * The most a file with the processor time of a process holds.
     */
    private const int USED_BYTES_LIMIT = 24;

    /**
     * The seconds within which a file with a processor time still counts for now; the program beside the process writes
     * it every minute.
     */
    private const int USED_SECONDS_LIMIT = 110;

    /**
     * The code of a program that was killed.
     */
    private const int KILLED_EXIT_CODE = 137;

    /**
     * The endings of the files a start of a process writes that say how it went.
     */
    private const array START_FILES = ['group', 'code', 'left', 'used', 'memory', 'log'];

    public function __construct(
        private DockerService $docker,
        private JournalFilesystem $files,
        #[Config('journal.accounts.driver_stdio_root')]
        private string $sharedRoot,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function refusalFor(string $actorId): Option
    {
        if ($this->runningContainerOf($actorId)->isDefined()) {
            return new None();
        }

        return new Some(__('core.engine.shell.process_refused.no_container'));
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
            self::EXECUTABLE,
            $start->processId,
            self::FOLDER_IN_CONTAINER,
            $start->command,
        ];

        $environment = new EnvironmentVariableBag()->with(DriverStartOptions::TOKEN_VARIABLE, $start->token);

        $exec = $start->workingFolder
            ->map(ExecStart::inFolder($command, ?, $environment))
            ->getOrElse(ExecStart::inContainerFolder($command, $environment));

        $this->removeEarlierFiles($start);

        return $this->run($start->actorId, $exec);
    }

    /**
     * Removes what an earlier start of the process left, so it does not count for this one.
     */
    private function removeEarlierFiles(ProcessStartOptions $start): void
    {
        $folder = new AgentContainer($start->actorId)->processesFolderIn($this->sharedRoot);

        foreach (self::START_FILES as $extension) {
            $this->files->delete("{$folder}/{$start->processId}.{$extension}");
        }
    }

    /**
     * {@inheritDoc}
     *
     * The program beside the process first writes the file of its group.
     */
    #[Override]
    public function isHandedOver(string $actorId, string $processId): bool
    {
        $folder = new AgentContainer($actorId)->processesFolderIn($this->sharedRoot);

        return $this->files->writtenAtIn($folder, "{$processId}.group")->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function outputOf(string $actorId, string $processId): Option
    {
        $folder = new AgentContainer($actorId)->processesFolderIn($this->sharedRoot);

        return $this->files->textEndIn($folder, "{$processId}.log", self::OUTPUT_BYTES_LIMIT)
            ->map(EscapeRemover::plainTextOf(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lastPrintedAt(string $actorId, string $processId): Option
    {
        $folder = new AgentContainer($actorId)->processesFolderIn($this->sharedRoot);

        return $this->files->writtenAtIn($folder, "{$processId}.log");
    }

    /**
     * {@inheritDoc}
     *
     * The program beside the process keeps the time in a file, in hundredths of a second.
     */
    #[Override]
    public function usedSecondsOf(string $actorId, string $processId): Option
    {
        $folder = new AgentContainer($actorId)->processesFolderIn($this->sharedRoot);
        $file = "{$processId}.used";
        $recentFrom = now()->getTimestamp() - self::USED_SECONDS_LIMIT;

        return $this->files->writtenAtIn($folder, $file)
            ->filter(static fn (int $at): bool => $at >= $recentFrom)
            ->flatMap(fn (): Option => $this->files->textEndIn($folder, $file, self::USED_BYTES_LIMIT))
            ->map(static fn (string $used): float => (int) $used / 100);
    }

    /**
     * {@inheritDoc}
     *
     * The program beside the process keeps it in a file.
     */
    #[Override]
    public function usedMemoryOf(string $actorId, string $processId): Option
    {
        $folder = new AgentContainer($actorId)->processesFolderIn($this->sharedRoot);

        return $this->files->textEndIn($folder, "{$processId}.memory", self::USED_BYTES_LIMIT)
            ->flatMap(UsedMemoryData::fromReport(...));
    }

    /**
     * {@inheritDoc}
     *
     * Without its container nothing of the process runs any more.
     */
    #[Override]
    public function stop(string $actorId, string $processId): bool
    {
        $command = [self::STOP_EXECUTABLE, $processId, self::FOLDER_IN_CONTAINER];
        $exec = ExecStart::inContainerFolder($command, new EnvironmentVariableBag());

        return ! $this->run($actorId, $exec);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stopSegments(string $actorId, string $processId, array $segmentIds): void
    {
        foreach ($segmentIds as $segmentId) {
            $command = [self::STOP_EXECUTABLE, self::SEGMENT_OPTION, $segmentId, self::FOLDER_IN_CONTAINER];

            $this->run($actorId, ExecStart::inContainerFolder($command, new EnvironmentVariableBag()));
        }
    }

    /**
     * {@inheritDoc}
     *
     * The program beside the process leaves its code in the agent's folder; without its container it runs no more.
     */
    #[Override]
    public function unreportedEndOf(string $actorId, string $processId): Option
    {
        $folder = new AgentContainer($actorId)->processesFolderIn($this->sharedRoot);
        $code = $this->files->textEndIn($folder, "{$processId}.code", self::CODE_BYTES_LIMIT)->map(intval(...));

        if ($code->isDefined() || $this->runningContainerOf($actorId)->isDefined()) {
            return $code;
        }

        return new Some(self::KILLED_EXIT_CODE);
    }

    /**
     * {@inheritDoc}
     *
     * The script that stops them leaves a file for each one it could not end.
     */
    #[Override]
    public function isSeenRunning(string $actorId, array $ids): bool
    {
        $folder = new AgentContainer($actorId)->processesFolderIn($this->sharedRoot);

        return array_any($ids, fn (string $id): bool => $this->files->writtenAtIn($folder, "{$id}.left")->isDefined());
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
        $container = $this->docker->inspectNamed($name);

        return $container->filter(static fn (ContainerInspection $found): bool => $found->isRunning());
    }
}
