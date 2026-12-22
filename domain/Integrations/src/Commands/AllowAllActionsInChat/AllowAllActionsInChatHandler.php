<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\AllowAllActionsInChat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Models\IntegrationAccount;

#[Handles(AllowAllActionsInChatCommand::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class AllowAllActionsInChatHandler extends CommandHandler
{
    /**
     * Allows everything in the chat; only the account's owner may.
     */
    public function handle(
        AllowAllActionsInChatCommand $command,
        IntegrationAccount $account,
        Actor $actor,
    ): IntegrationAccount {
        $account->allowAllIn($command->inboxId, $actor);

        return $account;
    }
}
