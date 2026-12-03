<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\Events\Listener;
use App\Bus\Contracts\RequestKey;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use Domain\Chat\Events\ChatStarted;

/**
 * Once a started chat commits, sends its first message, when it has one, as the starter's own, under a key of the start's request so a
 * retry sends it once.
 */
final readonly class SendChatFirstMessage implements Listener
{
    public function __construct(private CommandBus $commands, private RequestKey $keys) {}

    public function handle(ChatStarted $event): void
    {
        if ($event->firstMessage === null) {
            return;
        }

        $this->keys->forPart(
            "chat-first-message-{$event->inboxId}",
            fn () => $this->commands->run(new SendMessageCommand($event->inboxId, $event->firstMessage)),
        );
    }
}
