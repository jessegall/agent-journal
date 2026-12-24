<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateRepositoryPublication;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Integrations\Commands\RepositoryPublicationCommand;
use Domain\Integrations\Data\CreateRepositoryPublicationData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\RepositoryPublicationResource;
use Domain\Projects\Models\Project;

/**
 * Publishes a project to a new repository of a connected account.
 *
 * @extends RepositoryPublicationCommand<RepositoryPublicationResource>
 */
#[PageCommand(outcome: PageOutcome::NewRecord)]
#[Policy(IntegrationAccount::class, Authorize::Use)]
#[Policy(Project::class, Authorize::Update)]
final readonly class CreateRepositoryPublicationCommand extends RepositoryPublicationCommand implements
    AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        #[Target(Project::class)]
        public string $projectId,
        public CreateRepositoryPublicationData $data,
    ) {}
}
