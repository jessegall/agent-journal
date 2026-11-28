<?php

declare(strict_types=1);

namespace Domain\Chat\Commands\StartChat;

use App\Bus\Contracts\CommandBus;
use App\Inboxes\Commands\OpenInbox\OpenInboxCommand;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use Domain\Chat\Commands\Support\ChatCommandHandler;

/**
 * Opens the members' inbox through Core and sends the first message into it in the same transaction, so a refused
 * message leaves no new chat behind. Chat never picks how a message is handled.
 */
final readonly class StartChatHandler extends ChatCommandHandler
{
    public function __construct(private CommandBus $commands) {}

    public function handle(StartChatCommand $command): string
    {
        $inboxId = $this->commands->run(new OpenInboxCommand($command->members, $command->title));

        if ($command->firstMessage !== null) {
            $this->commands->run(new SendMessageCommand($inboxId, $command->firstMessage));
        }

        return $inboxId;
    }
}
