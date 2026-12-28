<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ReleaseProjectDocker;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\ReleaseProjectDockerData;
use Domain\Projects\Models\FolderDocker;
use Domain\Projects\Models\Project;

#[Handles(ReleaseProjectDockerCommand::class)]
final readonly class ReleaseProjectDockerHandler extends CommandHandler
{
    /**
     * Releases every store the container still holds; their data stays.
     */
    public function handle(ReleaseProjectDockerData $data): void
    {
        $held = FolderDocker::queryUnder(Project::query())->heldBy($data->container)->get();

        foreach ($held as $store) {
            $store->release($data);
        }
    }
}
