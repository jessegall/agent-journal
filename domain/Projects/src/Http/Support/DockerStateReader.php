<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Support;

use Domain\Projects\Enums\DockerState;
use Domain\Projects\Enums\ProjectDockerStatus;
use Domain\Projects\Models\FolderDocker;
use Domain\Projects\Support\ProjectDockerRunner;
use Illuminate\Http\Client\ConnectionException;

/**
 * Reads the state of a project's containers from the server's Docker itself, for the dialog of that project.
 */
final readonly class DockerStateReader
{
    public function __construct(private ProjectDockerRunner $docker) {}

    /**
     * Whether the folder's Docker runs, or was refused; unknown while the server's Docker does not answer.
     */
    public function stateOf(FolderDocker $store): DockerState
    {
        if ($store->status->is(ProjectDockerStatus::Refused)) {
            return DockerState::Refused;
        }

        try {
            $isRunning = $this->docker->isRunning($store->asResource());
        } catch (ConnectionException) {
            return DockerState::Unknown;
        }

        if ($isRunning) {
            return DockerState::Running;
        }

        return DockerState::Stopped;
    }
}
