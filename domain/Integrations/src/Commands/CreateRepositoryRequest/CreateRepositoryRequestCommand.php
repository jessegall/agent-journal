<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateRepositoryRequest;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Data\RequestedRepositoryData;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Asks the user of an account to allow a repository in a chat, once.
 *
 * @extends IntegrationAccountCommand<null>
 */
#[InternalCommand]
final readonly class CreateRepositoryRequestCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public string $inboxId,
        public RequestedRepositoryData $repository,
    ) {}
}
