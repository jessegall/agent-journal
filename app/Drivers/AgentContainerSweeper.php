<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerSummary;
use App\Engine\Docker\Dto\ExecStart;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\ReachableDocker;
use App\Engine\Drivers\AgentContainer;
use App\Engine\Files\JournalFilesystem;
use App\Engine\Shell\Dto\LeftCommand;
use App\Engine\Shell\LeftCommandLog;
use Illuminate\Container\Attributes\Config;

/**
 * Has every running container of an agent end what belongs to no command that runs there, and in the containers that
 * agent started in the Docker of its project. It never waits for one: the next round writes down what was ended.
 */
final readonly class AgentContainerSweeper
{
    /**
     * The script in every agent image that ends what was left.
     */
    private const string EXECUTABLE = '/usr/local/bin/journal-container-sweep';

    /**
     * The file in the folder of the processes with a line for each command the script ended.
     */
    private const string ENDED_FILE = 'swept';

    /**
     * The most of that file that is read, as the agent may write in the folder too.
     */
    private const int ENDED_BYTES_LIMIT = 8192;

    public function __construct(
        private DockerService $docker,
        private JournalFilesystem $files,
        private LeftCommandLog $log,
        #[Config('journal.accounts.driver_stdio_root')]
        private string $sharedRoot,
        private ReachableDocker $reachable,
    ) {}

    /**
     * Writes down what the last round ended in each container and starts the next one. A container that just stopped
     * holds up no other.
     */
    public function __invoke(): void
    {
        foreach ($this->reachable->listed($this->docker->containers(...)) as $container) {
            if (! $container->isRunning()) {
                continue;
            }

            foreach ($container->actorId() as $actorId) {
                rescue(function () use ($actorId, $container): void {
                    $this->recordEnded($actorId);
                    $this->sweep($container);
                });
            }
        }
    }

    /**
     * Starts the script in the container; an image from before the script has none, so nothing happens there.
     */
    private function sweep(ContainerSummary $container): void
    {
        $folder = Mount::DRIVER_STDIO_FOLDER.'/'.AgentContainer::PROCESSES;
        $exec = new ExecStart(['sh', self::EXECUTABLE, $folder, $container->name()]);

        $this->docker->runDetachedExec($this->docker->createExec($container->id, $exec));
    }

    /**
     * Writes a line in the system log for each command the last round ended, once.
     */
    private function recordEnded(string $actorId): void
    {
        $folder = new AgentContainer($actorId)->processesFolderIn($this->sharedRoot);

        foreach ($this->files->textEndIn($folder, self::ENDED_FILE, self::ENDED_BYTES_LIMIT) as $text) {
            $this->files->delete("{$folder}/".self::ENDED_FILE);

            foreach (explode("\n", $text) as $line) {
                foreach (LeftCommand::fromText($line) as $command) {
                    $this->log->record($actorId, $command);
                }
            }
        }
    }
}
