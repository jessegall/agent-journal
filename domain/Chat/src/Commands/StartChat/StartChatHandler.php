<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartChat;

use App\Bus\Answers\AfterCommit;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Events\ChatStarted;
use Generator;

/**
 * Opens the members' inbox through Core; a first message goes out after the open commits, through ChatStarted, since
 * sending needs a transaction of its own isolation. Chat never picks how a message is handled.
 */
final readonly class StartChatHandler extends ChatCommandHandler
{
    /**
     * @return Generator<int, OpenInboxCommand|AfterCommit, string, string>
     */
    public function handle(StartChatCommand $command): Generator
    {
        $inboxId = yield new OpenInboxCommand($command->members, $command->title);

        if ($command->firstMessage !== null) {
            yield new AfterCommit(new ChatStarted($inboxId, $command->firstMessage));
        }

        return $inboxId;
    }
}
