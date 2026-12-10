<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartChat;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Generator;

/**
 * Opens the members' inbox through Core and sends the first message in it when one is given, in one transaction.
 *
 * @deprecated
 */
#[Atomic]
final readonly class StartChatHandler extends ChatCommandHandler
{
    use InteractsWithBus;

    /**
     * @return Generator<int, OpenInboxCommand|SendMessageCommand, mixed, RecordIdentity>
     */
    public function handle(StartChatCommand $command): Generator
    {
        $inbox = yield from $this->childResult(new OpenInboxCommand($command->members, $command->title));

        $firstMessage = $command->firstMessage;

        if ($firstMessage !== null) {
            yield new SendMessageCommand($inbox->id, $firstMessage);
        }

        return $inbox;
    }
}
