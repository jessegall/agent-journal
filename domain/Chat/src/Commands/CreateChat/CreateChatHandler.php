<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\CreateChat;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Chat\Commands\Concerns\StartsChats;
use Domain\Chat\Events\ChatStartedInProject;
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
        private CommandBus $commands,
    ) {}

    /**
     * Creates the chat's agent and its inbox in one transaction, puts the agent on the chosen or hidden profile, writes the first message, and
     * gives back the inbox.
     *
     * @param  CreateChatCommand  $command
     * @param  Account  $account
     * @return Generator<int, ChatStartedInProject, mixed, InboxResource>
     */
    public function handle(CreateChatCommand $command, Account $account): Generator
    {
        foreach ($command->hiddenProfile as $hidden) {
            $profile = $hidden->profile;

            $this->profiles->createHidden(
                $hidden->key,
                $profile->name,
                $profile->program,
                $profile->model,
                $profile->brief,
                $profile->effort,
                $profile->isMainAgent,
                $profile->access,
                $profile->requirements,
                $profile->excludedInstructions,
            );
        }

        $conversation = $this->startConversation($account, $command->accountId, $command->data);

        foreach ($command->profileId as $profileId) {
            $this->profiles->addAgent($profileId, $conversation->agentActorId);
        }

        foreach ($command->hiddenProfile as $hidden) {
            $this->profiles->addHiddenAgent($hidden->key, $conversation->agentActorId);
        }

        $inbox = yield from $this->linkChat($conversation, $command->data, $command->projectId, $command->subject);

        foreach ($command->message as $message) {
            $this->inboxes->createMessage($inbox->id, body: $message->body, files: $message->files);
        }

        return $inbox;
    }
}
