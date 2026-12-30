<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Drivers\AgentContainer;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Clears the folders the journal shares with the containers of agents: a folder for each turn, and the files of
 * processes.
 */
final readonly class AgentFolderCleaner
{
    /**
     * The file a driver that stays open between turns has in the folder of its first turn for as long as it runs.
     */
    private const string RUNNING_FILE = 'provider.group';

    public function __construct(
        private Filesystem $files,
        #[Config('journal.accounts.driver_stdio_root')]
        private string $root,
    ) {}

    /**
     * Removes the folder of each turn that ended, right before the agent's next one; that of a driver that is still
     * open stays.
     */
    public function removeEndedTurns(string $actorId): void
    {
        foreach ($this->turnFoldersOf($actorId) as $folder) {
            if (! $this->files->exists("{$folder}/".self::RUNNING_FILE)) {
                $this->files->deleteDirectory($folder);
            }
        }
    }

    /**
     * Removes the folders of all turns, once the agent's container is gone and none can run.
     */
    public function removeTurns(string $actorId): void
    {
        foreach ($this->turnFoldersOf($actorId) as $folder) {
            $this->files->deleteDirectory($folder);
        }
    }

    /**
     * Removes all the journal shared with the container of an agent that works no more.
     */
    public function remove(string $actorId): void
    {
        $this->files->deleteDirectory(new AgentContainer($actorId)->sharedFolderIn($this->root));
    }

    /**
     * Removes what the processes printed and the other files their script left, whichever agent ran them.
     *
     * @param  list<string>  $processIds
     */
    public function removeFilesOfProcesses(array $processIds): void
    {
        foreach ($this->files->glob("{$this->root}/agent-*/".AgentContainer::PROCESSES.'/*.*') as $path) {
            if (in_array($this->files->name($path), $processIds, true)) {
                $this->files->delete($path);
            }
        }
    }

    /**
     * The folders of the agent's turns, each named by an id of its own.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function turnFoldersOf(string $actorId): array
    {
        $folder = new AgentContainer($actorId)->sharedFolderIn($this->root);

        if (! $this->files->isDirectory($folder)) {
            return [];
        }

        return array_values(array_filter($this->files->directories($folder), self::isTurn(...)));
    }

    /**
     * Whether the folder is named for a turn.
     */
    private static function isTurn(string $path): bool
    {
        return Str::isUlid(strtoupper(basename($path)));
    }
}
