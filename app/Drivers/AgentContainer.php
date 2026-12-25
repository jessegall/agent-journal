<?php

declare(strict_types=1);

namespace App\Drivers;

use Illuminate\Support\Str;

/**
 * The container an agent's turns and processes run in: its name, and the folder the journal shares with it.
 */
final readonly class AgentContainer
{
    public const string NAME_PREFIX = 'journal-agent-';

    /**
     * The folder of the processes, in the shared folder.
     */
    public const string PROCESSES = 'processes';

    /**
     * The name the driver of the agent's running turn is stopped by, beside the processes the agent started.
     */
    public const string TURN_PROCESS = 'turn';

    /**
     * How the name of the shared folder starts, before the id of the actor.
     */
    private const string SHARED_FOLDER_PREFIX = 'agent-';

    public function __construct(private string $actorId) {}

    /**
     * The actors whose containers shared one of these folders; any other folder is left out.
     *
     * @param  array<int, string>  $folders
     * @return list<string>
     */
    public static function actorIdsOf(array $folders): array
    {
        $names = array_map(basename(...), $folders);
        $shared = array_filter($names, static fn (string $name): bool => str_starts_with($name, self::SHARED_FOLDER_PREFIX));

        return array_values(array_map(self::actorIdIn(...), $shared));
    }

    /**
     * The id of the actor in the name of a shared folder.
     */
    private static function actorIdIn(string $name): string
    {
        return Str::after($name, self::SHARED_FOLDER_PREFIX);
    }

    /**
     * The container's name in Docker.
     */
    public function name(): string
    {
        return self::NAME_PREFIX.strtolower($this->actorId);
    }

    /**
     * The folder shared with the container, under the root of all shared folders.
     */
    public function sharedFolderIn(string $root): string
    {
        $folder = strtolower($this->actorId);

        return "{$root}/".self::SHARED_FOLDER_PREFIX.$folder;
    }

    /**
     * The folder in the shared folder that holds what the agent's processes printed, the one part of it the agent itself
     * writes in.
     */
    public function processesFolderIn(string $root): string
    {
        return $this->sharedFolderIn($root).'/'.self::PROCESSES;
    }
}
