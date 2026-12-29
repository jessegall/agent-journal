<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ReleaseSignInRenewal;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Gives the renewal of a sign-in free again, after it failed.
 *
 * @extends Command<null>
 */
#[InternalCommand]
final readonly class ReleaseSignInRenewalCommand extends Command
{
    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public string $reference,
    ) {}
}
