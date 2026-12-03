<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReadShownMessages;

use App\Bus\Attributes\AtomicChildren;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Generator;

/**
 * Reads each shown message once, in one transaction.
 */
#[AtomicChildren('Every shown message is read together.')]
final readonly class ReadShownMessagesHandler extends ChatCommandHandler
{
    /**
     * @return Generator<int, ReadMessageCommand, mixed, null>
     */
    public function handle(ReadShownMessagesCommand $command): Generator
    {
        foreach (array_unique($command->messageIds) as $messageId) {
            yield new ReadMessageCommand($messageId);
        }

        return null;
    }
}
