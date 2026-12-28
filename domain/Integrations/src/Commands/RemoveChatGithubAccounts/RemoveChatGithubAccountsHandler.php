<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RemoveChatGithubAccounts;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Integrations\Models\ChatAccount;

#[Handles(RemoveChatGithubAccountsCommand::class)]
final readonly class RemoveChatGithubAccountsHandler extends CommandHandler
{
    /**
     * Leaves each chat that uses an account of the owner without one.
     */
    public function handle(RemoveChatGithubAccountsCommand $command): void
    {
        foreach (ChatAccount::query()->forAccountOwner($command->ownerActorId)->inPartsById() as $chosen) {
            $chosen->delete();
        }
    }
}
