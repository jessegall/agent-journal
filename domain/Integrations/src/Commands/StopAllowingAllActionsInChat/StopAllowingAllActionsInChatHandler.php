<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StopAllowingAllActionsInChat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Models\IntegrationAccount;

#[RequiresOptionalDomain(ChatDomain::class)]
#[Handles(StopAllowingAllActionsInChatCommand::class)]
final readonly class StopAllowingAllActionsInChatHandler extends CommandHandler
{
    /**
     * Requests the owner's approval in the chat again; only the account's owner may.
     */
    public function handle(
        StopAllowingAllActionsInChatCommand $command,
        IntegrationAccount $account,
        Actor $actor,
    ): IntegrationAccount {
        $account->stopAllowingAllIn($command->inboxId, $actor);

        return $account;
    }
}
