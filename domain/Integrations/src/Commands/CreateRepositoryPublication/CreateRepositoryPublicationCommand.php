<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateRepositoryPublication;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\RepositoryPublicationCommand;
use Domain\Integrations\Data\CreateRepositoryPublicationData;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Publishes a project to a new repository of a connected account.
 */
final readonly class CreateRepositoryPublicationCommand extends RepositoryPublicationCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public string $projectId,
        public CreateRepositoryPublicationData $data,
    ) {}
}
