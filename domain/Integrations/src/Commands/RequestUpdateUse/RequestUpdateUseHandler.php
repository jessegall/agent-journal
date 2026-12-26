<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RequestUpdateUse;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\IntegrationAccount;

#[Handles(RequestUpdateUseCommand::class)]
final readonly class RequestUpdateUseHandler extends CommandHandler
{
    /**
     * Shows the question at the account; an earlier choice stays.
     */
    public function handle(IntegrationAccount $account): IntegrationAccount
    {
        $account->requestUpdateUse();

        return $account;
    }
}
