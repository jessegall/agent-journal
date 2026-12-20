<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RenewSignIn;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Data\RenewSignInData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;

/**
 * Gives an account the sealed sign-in its service gave in the place of the one that ended.
 *
 * @extends IntegrationAccountCommand<IntegrationAccountResource>
 */
#[InternalCommand]
final readonly class RenewSignInCommand extends IntegrationAccountCommand
{
    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public RenewSignInData $data,
    ) {}
}
