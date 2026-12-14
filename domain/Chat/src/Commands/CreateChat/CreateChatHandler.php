<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChat;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Chat\Commands\Concerns\StartsChats;
use Domain\Core\Actors\ActorsApi;
use Domain\Core\Agents\AgentsApi;
use Domain\Core\Inboxes\InboxesApi;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Profiles\ProfilesApi;
use Generator;

#[Handles(CreateChatCommand::class)]
final readonly class CreateChatHandler extends CommandHandler
{
    use StartsChats;

    public function __construct(
        private AgentsApi $agents,
        private ProfilesApi $profiles,
        private InboxesApi $inboxes,
        private ActorsApi $actors,
    ) {}

    /**
     * Creates the chat's agent and its inbox in one transaction, and gives back the inbox.
     *
     * @param  CreateChatCommand  $command
     * @param  Account  $account
     * @return Generator<int, AtomicCommandBatch, InboxResource, InboxResource>
     */
    public function handle(CreateChatCommand $command, Account $account): Generator
    {
        $steps = $this->chatSteps(
            $command->authenticatedActorId,
            $account,
            $command->accountId,
            $command->data,
            $command->projectId,
            $command->profileId,
            $command->subject,
        );

        return yield $this->atomic($steps);
    }
}
