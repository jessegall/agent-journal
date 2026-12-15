<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartSubjectChat;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Chat\Commands\Concerns\StartsChats;
use Domain\Chat\Commands\Concerns\WritesChatMessages;
use Domain\Chat\Events\ChatStartedInProject;
use Domain\Core\Actors\ActorsApi;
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
    use WritesChatMessages;

    public function __construct(
        private AgentsApi $agents,
        private ProfilesApi $profiles,
        private InboxesApi $inboxes,
        private ActorsApi $actors,
        private CommandBus $commands,
    ) {}

    /**
     * Brings the hidden profile, starts the chat about the record on it, writes its first message in it, and gives back
     * the inbox.
     *
     * @param  StartSubjectChatCommand  $command
     * @param  Account  $account
     * @param  Actor  $actor
     * @return Generator<int, ChatStartedInProject, mixed, InboxResource>
     */
    public function handle(StartSubjectChatCommand $command, Account $account, Actor $actor): Generator
    {
        $profile = $this->profiles->createHidden($command->profileKey, $command->profile);

        $profileId = new Some($profile->id);
        $subject = new Some($command->subject);

        $chat = $this->startChat(
            $actor,
            $account,
            $command->accountId,
            $command->chat,
            None::create(),
            $profileId,
            $subject,
        );

        $inbox = yield from $chat;

        $this->writeMessage($inbox->id, $command->message, None::create());

        return $inbox;
    }
}
