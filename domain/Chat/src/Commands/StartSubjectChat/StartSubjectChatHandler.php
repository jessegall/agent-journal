<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartSubjectChat;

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
use PhpOption\None;
use PhpOption\Some;

#[Handles(StartSubjectChatCommand::class)]
final readonly class StartSubjectChatHandler extends CommandHandler
{
    use StartsChats;

    public function __construct(
        private AgentsApi $agents,
        private ProfilesApi $profiles,
        private InboxesApi $inboxes,
        private CommandBus $commands,
    ) {}

    /**
     * Brings the hidden profile, starts the chat about the record on it, writes its first message in it, and gives back
     * the inbox.
     *
     * @param  StartSubjectChatCommand  $command
     * @param  Account  $account
     * @return Generator<int, ChatStartedInProject, mixed, InboxResource>
     */
    public function handle(StartSubjectChatCommand $command, Account $account): Generator
    {
        $this->profiles->createHidden($command->profileKey, $command->profile);

        $conversation = $this->startConversation($account, $command->accountId, $command->chat);

        $this->profiles->addHiddenAgent($command->profileKey, $conversation->agentActorId);

        $subject = new Some($command->subject);
        $chat = $this->linkChat($conversation, $command->chat, None::create(), $subject);

        $inbox = yield from $chat;

        $this->inboxes->createMessage($inbox->id, $command->message);

        return $inbox;
    }
}
