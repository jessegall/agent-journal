<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ClaimSignInRenewal;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Takes the renewal of the sign-in the reference names for one caller; whether it was free.
 *
 * @extends Command<bool>
 */
#[InternalCommand]
final readonly class ClaimSignInRenewalCommand extends Command
{
    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public string $reference,
    ) {}
}
