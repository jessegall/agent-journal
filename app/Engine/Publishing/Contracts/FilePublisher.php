<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Contracts;

use App\Engine\Publishing\Resources\PublicationVersionResource;

/**
 * Puts a complete version where the agent's next turn finds it.
 */
interface FilePublisher
{
    /**
     * Writes the version's files beside the agent's earlier versions, checks every one, and only then makes it the version
     * the agent's next turn reads; gives the folder a container mounts for it.
     *
     * @param  string  $actorId
     * @param  PublicationVersionResource  $version
     * @param  list<AgentFile>  $files
     * @return string
     */
    public function install(string $actorId, PublicationVersionResource $version, array $files): string;
}
