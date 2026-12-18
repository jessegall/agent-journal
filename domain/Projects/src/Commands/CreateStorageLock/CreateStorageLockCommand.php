<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CreateStorageLock;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\CreateStorageLockData;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\StorageLockResource;

/**
 * Lets the actor write in a project's folder, refused while another actor writes in it or in a folder around or inside it.
 *
 * @extends ProjectCommand<StorageLockResource>
 */
final readonly class CreateStorageLockCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public string $storageId,
        #[Target(Actor::class)]
        public string $actorId,
        public CreateStorageLockData $data,
    ) {}
}
