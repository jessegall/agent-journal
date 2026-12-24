<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateRepositoryImport;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Integrations\Commands\RepositoryImportCommand;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\RepositoryImportResource;

/**
 * Creates a waiting import of a repository the account can read, and starts its clone.
 *
 * @extends RepositoryImportCommand<RepositoryImportResource>
 */
#[Atomic]
#[PageCommand(outcome: PageOutcome::NewRecord)]
#[Policy(IntegrationAccount::class, Authorize::Use)]
final readonly class CreateRepositoryImportCommand extends RepositoryImportCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public CreateRepositoryImportData $data,
    ) {}
}
