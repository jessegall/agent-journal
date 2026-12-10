<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateIntegrationAccount;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\CreateIntegrationAccountData;
use Domain\Integrations\Models\IntegrationAccount;

#[Handles(CreateIntegrationAccountCommand::class)]
final readonly class CreateIntegrationAccountHandler extends CommandHandler
{
    /**
     * Creates the waiting account with its one-time code.
     */
    public function handle(Actor $actor, CreateIntegrationAccountData $data): IntegrationAccount
    {
        return IntegrationAccount::create($actor, $data);
    }
}
