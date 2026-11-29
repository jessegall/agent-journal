<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\RequestKey;
use App\Contracts\Events\Listener;
use App\Events\Agents\NewConversationOpened;
use App\Messages\Commands\SendMessage\SendMessageCommand;

/**
 * Once a new conversation commits, sends the first message the user wrote in the dialog that starts a new agent, as their own, once.
 */
final readonly class SendNewConversationFirstMessage implements Listener
{
    public function __construct(private CommandBus $commands, private RequestKey $keys) {}

    public function handle(NewConversationOpened $event): void
    {
        $this->keys->forPart(
            "new-conversation-first-message-{$event->agentId}",
            fn () => $this->commands->run(new SendMessageCommand($event->inboxId, $event->firstMessage)),
        );
    }
}
