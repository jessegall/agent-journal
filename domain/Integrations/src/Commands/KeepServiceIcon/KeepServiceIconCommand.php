<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\KeepServiceIcon;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Dto\FoundIcon;
use Domain\Integrations\Models\IntegrationAccount;

/**
 * Keeps the icon that was found for the service of an account, or that none was.
 *
 * @extends IntegrationAccountCommand<IntegrationAccount>
 */
#[InternalCommand]
final readonly class KeepServiceIconCommand extends IntegrationAccountCommand
{
    /**
     * @param  string  $accountId
     * @param  Option<FoundIcon>  $found
     */
    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
        public Option $found = new None(),
    ) {}
}
