<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CopyProjectStorage;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\StorageOperationResource;

/**
 * Copies the project's current files into a new volume and compares both; the project switches to it only when requested.
 *
 * @extends ProjectCommand<StorageOperationResource>
 */
#[PageCommand]
#[Policy(Project::class, Authorize::Update)]
final readonly class CopyProjectStorageCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
    ) {}
}
