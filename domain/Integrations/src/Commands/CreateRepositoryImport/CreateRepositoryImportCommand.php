<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateRepositoryImport;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\RepositoryImportCommand;
use Domain\Integrations\Data\CreateRepositoryImportData;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Creates a waiting import of a repository the account can read, and starts its clone.
 */
final readonly class CreateRepositoryImportCommand extends RepositoryImportCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public CreateRepositoryImportData $data,
    ) {}
}
