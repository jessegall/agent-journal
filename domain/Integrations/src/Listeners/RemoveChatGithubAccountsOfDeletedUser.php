<?php

declare(strict_types=1);

namespace Domain\Integrations\Listeners;

use App\Engine\Bus\Contracts\CommandBus;
use App\Events\ActorLeft;
use Domain\Integrations\Commands\RemoveChatGithubAccounts\RemoveChatGithubAccountsCommand;

/**
 * Takes the GitHub accounts of a deleted user out of the chats that go to their heir, who cannot do that.
 */
final readonly class RemoveChatGithubAccountsOfDeletedUser
{
    public function __construct(private CommandBus $commands) {}

    /**
     * Leaves the chats without the accounts of who was deleted.
     */
    public function handle(ActorLeft $left): void
    {
        $this->commands->dispatch(new RemoveChatGithubAccountsCommand($left->actorId));
    }
}
