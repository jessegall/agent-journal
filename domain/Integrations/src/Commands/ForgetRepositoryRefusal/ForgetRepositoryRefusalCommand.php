<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ForgetRepositoryRefusal;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Dto\RepositoryAddress;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Forgets that GitHub was requested for a refused repository, as it did not say whether the account reaches it.
 *
 * @extends IntegrationAccountCommand<null>
 */
#[InternalCommand]
final readonly class ForgetRepositoryRefusalCommand extends IntegrationAccountCommand
{
    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public string $inboxId,
        public RepositoryAddress $repository,
    ) {}
}
