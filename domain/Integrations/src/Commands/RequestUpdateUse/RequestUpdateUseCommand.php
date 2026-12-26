<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RequestUpdateUse;

use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\IntegrationAccountCommand;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Resources\IntegrationAccountResource;

/**
 * Has the user of an account choose once whether updates of the journal may use it.
 *
 * @extends IntegrationAccountCommand<IntegrationAccountResource>
 */
final readonly class RequestUpdateUseCommand extends IntegrationAccountCommand
{
    public function __construct(
        #[Target(IntegrationAccount::class)]
        public string $accountId,
    ) {}
}
