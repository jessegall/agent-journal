<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\RequestKey;
use App\Contracts\Events\Listener;
use App\Events\Agents\NewChatOpened;
use App\Messages\Commands\SendMessage\SendMessageCommand;

/**
 * Once a new chat commits, sends the first message the user wrote in the New chat dialog, as their own, once.
 */
final readonly class SendNewChatFirstMessage implements Listener
{
    public function __construct(private CommandBus $commands, private RequestKey $keys) {}

    public function handle(NewChatOpened $event): void
    {
        $this->keys->forPart(
            "new-chat-first-message-{$event->agentId}",
            fn () => $this->commands->run(new SendMessageCommand($event->inboxId, $event->firstMessage)),
        );
    }
}
