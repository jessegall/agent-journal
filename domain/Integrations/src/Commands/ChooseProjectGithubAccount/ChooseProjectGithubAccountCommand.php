<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ChooseProjectGithubAccount;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\ProjectGithubAccountResource;
use Domain\Projects\Models\Project;

/**
 * Lets a project fetch and push its repository with this GitHub account from now on.
 *
 * @extends IntegrationAccountCommand<ProjectGithubAccountResource>
 */
#[PageCommand]
#[Policy(IntegrationAccount::class, Authorize::Update)]
#[Policy(Project::class, Authorize::Use)]
final readonly class ChooseProjectGithubAccountCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        #[Target(Project::class)]
        public string $projectId,
    ) {}
}
