<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartRecordChat;

use App\Engine\Bus\AtomicCommandBatch;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Chat\Commands\CreateChat\CreateChatCommand;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Core\Inboxes\Resources\InboxResource;
use Domain\Profiles\Commands\CreateHiddenProfile\CreateHiddenProfileCommand;
use Generator;
use PhpOption\None;
use PhpOption\Some;

#[Handles(StartRecordChatCommand::class)]
final readonly class StartRecordChatHandler extends CommandHandler
{
    /**
     * Starts the chat and writes its first message, and gives back the inbox.
     *
     * @return Generator<int, AtomicCommandBatch, InboxResource, InboxResource>
     */
    public function handle(StartRecordChatCommand $command): Generator
    {
        return yield $this->atomic(self::stepsOf($command));
    }

    /**
     * Brings the hidden profile, creates the chat about the record on it and writes the message in it.
     *
     * @return Generator<int, BusMessage, mixed, InboxResource>
     */
    private static function stepsOf(StartRecordChatCommand $command): Generator
    {
        $profile = yield new CreateHiddenProfileCommand($command->profileKey, $command->profile);

        $profileId = new Some($profile->id);
        $subject = new Some($command->subject);

        $inbox = yield new CreateChatCommand($command->accountId, $command->chat, None::create(), $profileId, $subject);

        yield new CreateChatMessageCommand($inbox->id, $command->message, None::create());

        return $inbox;
    }
}
