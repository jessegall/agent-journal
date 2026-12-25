<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Contracts;

use App\Engine\Options\Option;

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
     * Makes the written version of that digest the one the agent's next turn reads. The one before it stays for a turn
     * that still runs; older ones go.
     */
    public function select(string $actorId, string $digest): void;

    /**
     * Deletes every version of an agent that is no more.
     */
    public function delete(string $actorId): void;

    /**
     * The folder a container of the agent mounts.
     */
    public function folderOf(string $actorId): string;

    /**
     * The text of one file of the written version of that digest; none when the version holds no such file.
     *
     * @param  string  $actorId
     * @param  string  $digest
     * @param  string  $relative
     * @return Option<string>
     */
    public function read(string $actorId, string $digest, string $relative): Option;
}
