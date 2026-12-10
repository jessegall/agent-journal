<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Deprecated\Bus\Attributes\Listeners\InCommandTransaction;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Messages\Events\MessageSent;
use App\Deprecated\Resolvers\Inboxes\InboxResolver;
use Domain\Chat\Commands\CreateChatMessage\CreateChatMessageCommand;
use Domain\Chat\Enums\ChatMessageType;
use Domain\Chat\Support\Emoji;

/**
 * Every message sent into an inbox shows in its chat, in the same transaction; a reply whose whole body is one emoji
 * shows as a reaction on the message it answers.
 *
 * @deprecated
 */
#[InCommandTransaction]
final readonly class RecordChatMessage implements Listener
{
    public function __construct(private CommandBus $commands) {}

    public function handle(MessageSent $event): void
    {
        $inbox = InboxResolver::one($event->inboxId)->resolve();
        $message = $inbox->getMessage($event->messageId);

        $type = $event->targetMessageId !== null && Emoji::isOne($message->body)
            ? ChatMessageType::Reaction
            : ChatMessageType::Message;

        $this->commands->run(CreateChatMessageCommand::of($event->inboxId, $message, $type));
    }
}
