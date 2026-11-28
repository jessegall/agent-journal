<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartChat;

use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\CommandFacts;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;
use Domain\Chat\Events\ChatStarted;

/**
 * Opens the members' inbox through Core; a first message goes out after the open commits, through ChatStarted, since
 * sending needs a transaction of its own isolation. Chat never picks how a message is handled.
 */
final readonly class StartChatHandler extends ChatCommandHandler
{
    public function __construct(private CommandBus $commands, private CommandFacts $facts) {}

    public function handle(StartChatCommand $command): string
    {
        $inboxId = $this->commands->run(new OpenInboxCommand($command->members, $command->title));

        if ($command->firstMessage !== null) {
            $this->facts->publishAfterCommit(new ChatStarted($inboxId, $command->firstMessage));
        }

        return $inboxId;
    }
}
