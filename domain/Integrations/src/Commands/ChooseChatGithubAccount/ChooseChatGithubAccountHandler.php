<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ChooseChatGithubAccount;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Models\ChatGithubAccount;
use Domain\Integrations\Models\IntegrationAccount;

#[RequiresOptionalDomain(ChatDomain::class)]
#[Handles(ChooseChatGithubAccountCommand::class)]
final readonly class ChooseChatGithubAccountHandler extends CommandHandler
{
    public function __construct(
        private InboxesApi $inboxes,
    ) {}

    /**
     * Gives the chat the account; refused for an account of somebody else, one of another service, and in a chat of
     * somebody else.
     */
    public function handle(
        ChooseChatGithubAccountCommand $command,
        IntegrationAccount $account,
        Actor $actor,
    ): ChatGithubAccount {
        $account->assertUsedBy($actor);
        $account->assertCanClone();

        $ownerId = $this->inboxes->findOrFailById($command->inboxId)->ownerActorId;

        if ($ownerId->select($actor->actorId())->isEmpty()) {
            throw IntegrationAccountRefused::notChatOwner();
        }

        return ChatGithubAccount::create($account, $command->inboxId);
    }
}
