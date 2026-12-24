<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RenameIntegrationAccount;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Data\RenameIntegrationAccountData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;

/**
 * Gives an account another name, which sets it apart from others of its service.
 *
 * @extends IntegrationAccountCommand<IntegrationAccountResource>
 */
#[PageCommand]
#[Policy(IntegrationAccount::class, Authorize::Update)]
final readonly class RenameIntegrationAccountCommand extends IntegrationAccountCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public RenameIntegrationAccountData $data,
    ) {}
}
