<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StopUsingChatGithubAccount;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Enums\ChatAccountAccess;
use Domain\Integrations\Models\ChatAccount;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Support\ChatAccountReader;

#[RequiresOptionalDomain(ChatDomain::class)]
#[Handles(StopUsingChatGithubAccountCommand::class)]
final readonly class StopUsingChatGithubAccountHandler extends CommandHandler
{
    public function __construct(private ChatAccountReader $accounts) {}

    /**
     * Turns the account off in the chat; nothing when another one is chosen there by now.
     */
    public function handle(StopUsingChatGithubAccountCommand $command, IntegrationAccount $account): void
    {
        if ($this->accounts->accessIn($command->inboxId, $account)->isNot(ChatAccountAccess::Off)) {
            ChatAccount::create($account, $command->inboxId, ChatAccountAccess::Off);
        }
    }
}
