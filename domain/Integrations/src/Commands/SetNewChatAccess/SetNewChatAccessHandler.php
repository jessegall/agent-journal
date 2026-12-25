<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\SetNewChatAccess;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Data\SetNewChatAccessData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccountReader;

#[Handles(SetNewChatAccessCommand::class)]
final readonly class SetNewChatAccessHandler extends CommandHandler
{
    public function __construct(private ChatAccountReader $chatAccounts) {}

    /**
     * Sets it, and keeps what the account is in the chats there are.
     */
    public function handle(
        IntegrationAccount $account,
        Actor $actor,
        SetNewChatAccessData $data,
    ): IntegrationAccount {
        $account->setInNewChats($actor, $data->access, $this->chatAccounts->followingIds($account));

        return $account;
    }
}
