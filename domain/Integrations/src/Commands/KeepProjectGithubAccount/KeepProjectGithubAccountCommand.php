<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\KeepProjectGithubAccount;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\ProjectGithubAccountResource;

/**
 * Gives a project the account that was seen to read its repository.
 *
 * @extends IntegrationAccountCommand<ProjectGithubAccountResource>
 */
#[InternalCommand]
final readonly class KeepProjectGithubAccountCommand extends IntegrationAccountCommand
{
    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public string $projectId,
        public string $repository,
        public string $choiceId,
    ) {}
}
