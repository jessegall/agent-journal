<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RetryProjectImport;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Models\Project;
use Domain\Projects\Resources\StorageOperationResource;

/**
 * Brings the newest files of an import that failed once more, in a volume of its own.
 *
 * @extends ProjectCommand<StorageOperationResource>
 */
#[Atomic]
#[PageCommand]
#[Policy(Project::class, Authorize::Update)]
final readonly class RetryProjectImportCommand extends ProjectCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
    ) {}
}
