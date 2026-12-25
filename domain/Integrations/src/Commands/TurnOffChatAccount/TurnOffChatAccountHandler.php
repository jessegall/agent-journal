<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\TurnOffChatAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\ChatAccount;

#[Handles(TurnOffChatAccountCommand::class)]
final readonly class TurnOffChatAccountHandler extends CommandHandler
{
    /**
     * Turns it off.
     */
    public function handle(ChatAccount $chatAccount): ChatAccount
    {
        return $chatAccount->account->setIn($chatAccount->inbox_id, ChatAccountAccess::Off);
    }
}
