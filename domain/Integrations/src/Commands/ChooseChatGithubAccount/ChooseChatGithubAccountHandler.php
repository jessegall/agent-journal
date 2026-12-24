<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ChooseChatGithubAccount;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Models\ChatGithubAccount;
use Domain\Integrations\Models\IntegrationAccount;

#[RequiresOptionalDomain(ChatDomain::class)]
#[Handles(ChooseChatGithubAccountCommand::class)]
final readonly class ChooseChatGithubAccountHandler extends CommandHandler
{
    /**
     * Gives the chat the account; refused for an account of somebody else and for one of another service.
     */
    public function handle(
        ChooseChatGithubAccountCommand $command,
        IntegrationAccount $account,
        Actor $actor,
    ): ChatGithubAccount {
        $account->githubReferenceFor($actor);

        return ChatGithubAccount::create($account, $command->inboxId);
    }
}
