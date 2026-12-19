<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChat;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Chat\Commands\Concerns\StartsChats;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Data\StartedConversationData;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Profiles\Contracts\ProfilesApi;
use Generator;

#[Handles(CreateChatCommand::class)]
final readonly class CreateChatHandler extends CommandHandler
{
    use StartsChats;

    public function __construct(
        private AgentsApi $agents,
        private ProfilesApi $profiles,
        private InboxesApi $inboxes,
        private CommandBus $commands,
    ) {}

    /**
     * Creates the chat's agent and its inbox in one transaction, puts the agent on the chosen or hidden profile, writes the first message, and
     * gives back both.
     *
     * @param  CreateChatCommand  $command
     * @param  Account  $account
     * @return Generator<int, ChatStartedInProject, mixed, StartedConversationData>
     */
    public function handle(CreateChatCommand $command, Account $account): Generator
    {
        $conversation = $this->startConversation($account, $command->accountId, $command->data);

        $this->addToProfile($conversation->agentActorId, $command, $account);

        yield from $this->linkChat($conversation, $command->data, $command->project, $command->subject);

        foreach ($command->message as $message) {
            $this->inboxes->send($conversation->inbox->id, body: $message->body, files: $message->files);
        }

        return $conversation;
    }

    /**
     * Puts the chat's agent on the chosen profile or the hidden one, when the chat has either.
     */
    private function addToProfile(string $agentActorId, CreateChatCommand $command, Account $account): void
    {
        foreach ($command->profileId as $profileId) {
            $this->profiles->addAgent($profileId, $agentActorId);
        }

        foreach ($command->hiddenProfile as $hidden) {
            $this->profiles->addHiddenAgent(
                $agentActorId,
                $hidden,
                $account->provider,
                $command->data->model,
                $command->data->effort,
            );
        }
    }
}
