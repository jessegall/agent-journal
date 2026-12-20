<?php

declare(strict_types=1);

namespace App\Drivers;

/**
 * The container an agent's turns and processes run in: its name, and the folder the journal shares with it.
 */
final readonly class AgentContainer
{
    /**
     * The name prefix.
     */
    public const string NAME_PREFIX = 'journal-agent-';

    /**
     * The folder of the processes, in the shared folder.
     */
    public const string PROCESSES = 'processes';

    /**
     * The name the driver of the agent's running turn is stopped by, beside the processes the agent started.
     */
    public const string TURN_PROCESS = 'turn';

    public function __construct(private string $actorId) {}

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

        return "{$root}/agent-{$folder}";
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
