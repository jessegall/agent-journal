<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartChat;

use App\Bus\Results\AfterCommit;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Events\ChatStarted;
use Generator;

/**
 * Opens the members' inbox through Core and raises ChatStarted once the open commits, with or without a first message;
 * the first message goes out through that event, since sending needs a transaction of its own isolation.
 */
final readonly class StartChatHandler extends ChatCommandHandler
{
    /**
     * @return Generator<int, OpenInboxCommand|AfterCommit, string, string>
     */
    public function handle(StartChatCommand $command): Generator
    {
        $inboxId = yield new OpenInboxCommand($command->members, $command->title);

        yield new AfterCommit(new ChatStarted($inboxId, $command->firstMessage));

        return $inboxId;
    }
}
