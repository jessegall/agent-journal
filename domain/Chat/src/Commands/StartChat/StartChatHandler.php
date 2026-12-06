<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartChat;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Generator;

/**
 * Opens the members' inbox through Core and sends the first message in it when one is given, in one transaction.
 */
#[AtomicChildren('Opening text belongs to this chat opening.')]
final readonly class StartChatHandler extends ChatCommandHandler
{
    /**
     * @return Generator<int, OpenInboxCommand|SendMessageCommand, mixed, string>
     */
    public function handle(StartChatCommand $command): Generator
    {
        $inboxId = (yield from Child::run(new OpenInboxCommand($command->members, $command->title)))->get();

        if ($command->firstMessage !== null) {
            yield new SendMessageCommand($inboxId, $command->firstMessage);
        }

        return $inboxId;
    }
}
