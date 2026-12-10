<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\ReadShownMessages;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Generator;

/**
 * Reads each shown message once, in one transaction.
 *
 * @deprecated
 */
#[Atomic]
final readonly class ReadShownMessagesHandler extends ChatCommandHandler
{
    /**
     * @return Generator<int, ReadMessageCommand, mixed, void>
     */
    public function handle(ReadShownMessagesCommand $command): Generator
    {
        $inboxId = $command->inboxId;

        foreach (array_unique($command->messageIds) as $messageId) {
            yield new ReadMessageCommand($inboxId, $messageId);
        }
    }
}
