<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Contracts;

/**
 * Keeps the versions of an agent's files where its container finds them, and the one its next turn reads.
 */
interface FilePublisher
{
    /**
     * Writes the files of a version beside the agent's earlier versions and checks every one.
     *
     * @param  string  $actorId
     * @param  string  $digest
     * @param  list<AgentFile>  $files
     * @return void
     */
    public function write(string $actorId, string $digest, array $files): void;

    /**
     * Makes the written version of that digest the one the agent's next turn reads.
     */
    public function select(string $actorId, string $digest): void;

    /**
     * The folder a container of the agent mounts.
     */
    public function folderOf(string $actorId): string;
}
