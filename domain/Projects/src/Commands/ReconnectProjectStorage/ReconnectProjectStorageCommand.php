<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ReconnectProjectStorage;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\ReconnectProjectStorageData;
use Domain\Projects\Models\Project;

/**
 * Takes a project's folder again after it went missing or changed, at the same path or a new one.
 */
final readonly class ReconnectProjectStorageCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public string $storageId,
        public ReconnectProjectStorageData $data,
    ) {}
}
