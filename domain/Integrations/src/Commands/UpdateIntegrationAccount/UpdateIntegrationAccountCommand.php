<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateIntegrationAccount;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Data\UpdateIntegrationAccountData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;

/**
 * Connects a waiting account with the token its one-time code comes with.
 *
 * @extends IntegrationAccountCommand<IntegrationAccountResource>
 */
#[InternalCommand]
final readonly class UpdateIntegrationAccountCommand extends IntegrationAccountCommand
{
    /**
     * @param  string  $accountId
     * @param  UpdateIntegrationAccountData  $data
     * @param  Option<string>  $ownerId  the actor who gave the token; none for a token sent with the code alone
     */
    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public UpdateIntegrationAccountData $data,
        public Option $ownerId = new None(),
    ) {}
}
