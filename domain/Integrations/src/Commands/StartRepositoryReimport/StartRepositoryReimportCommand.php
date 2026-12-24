<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StartRepositoryReimport;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\RepositoryImportCommand;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Resources\RepositoryImportResource;

/**
 * Clones a failed import's repository again, at the newest commit of the same branch, into a new volume of the same
 * project.
 *
 * @extends RepositoryImportCommand<RepositoryImportResource>
 */
#[Atomic]
#[PageCommand]
#[Policy(RepositoryImport::class, Authorize::Update)]
final readonly class StartRepositoryReimportCommand extends RepositoryImportCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(RepositoryImport::class)]
        public string $importId,
    ) {}
}
