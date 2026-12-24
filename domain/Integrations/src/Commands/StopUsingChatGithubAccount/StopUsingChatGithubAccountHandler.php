<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StopUsingChatGithubAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Models\ChatGithubAccount;
use Domain\Integrations\Models\IntegrationAccount;

#[RequiresOptionalDomain(ChatDomain::class)]
#[Handles(StopUsingChatGithubAccountCommand::class)]
final readonly class StopUsingChatGithubAccountHandler extends CommandHandler
{
    /**
     * Leaves the chat without the account; nothing when it uses another one by now.
     */
    public function handle(StopUsingChatGithubAccountCommand $command, IntegrationAccount $account): void
    {
        ChatGithubAccount::query()->forChat($command->inboxId)->forAccount($account->id)->option()->forAll(
            static fn (ChatGithubAccount $chosen): bool => $chosen->delete(),
        );
    }
}
