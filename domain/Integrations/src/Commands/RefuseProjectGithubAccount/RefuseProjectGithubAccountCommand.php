<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RefuseProjectGithubAccount;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Enums\CheckRefusal;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\ProjectGithubAccountResource;

/**
 * Keeps why a project did not get the account.
 *
 * @extends IntegrationAccountCommand<ProjectGithubAccountResource>
 */
#[InternalCommand]
final readonly class RefuseProjectGithubAccountCommand extends IntegrationAccountCommand
{
    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public string $projectId,
        public CheckRefusal $reason,
        public string $choiceId,
    ) {}
}
