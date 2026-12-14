<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartSubjectChat;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Drivers\Accounts\Models\Account;
use Domain\Chat\Commands\Concerns\StartsChats;
use Domain\Chat\Commands\Concerns\WritesChatMessages;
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
    ) {}

    /**
     * Starts the chat and writes its first message, and gives back the inbox.
     *
     * @param  StartSubjectChatCommand  $command
     * @param  Account  $account
     * @return Generator<int, AtomicCommandBatch, InboxResource, InboxResource>
     */
    public function handle(StartSubjectChatCommand $command, Account $account): Generator
    {
        return yield $this->atomic($this->stepsOf($command, $account));
    }

    /**
     * Brings the hidden profile, creates the chat about the record on it and writes the message in it.
     *
     * @param  StartSubjectChatCommand  $command
     * @param  Account  $account
     * @return Generator<int, BusMessage, mixed, InboxResource>
     */
    private function stepsOf(StartSubjectChatCommand $command, Account $account): Generator
    {
        $profile = yield $this->profiles->createHiddenProfileCommand($command->profileKey, $command->profile);

        $profileId = new Some($profile->id);
        $subject = new Some($command->subject);

        $chat = $this->chatSteps(
            $command->authenticatedActorId,
            $account,
            $command->accountId,
            $command->chat,
            None::create(),
            $profileId,
            $subject,
        );

        $inbox = yield from $chat;

        yield from $this->messageSteps($inbox->id, $command->message, None::create());

        return $inbox;
    }
}
