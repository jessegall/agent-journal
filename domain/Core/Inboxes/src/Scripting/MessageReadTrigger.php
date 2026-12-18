<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Scripting;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Scripting\Contracts\ScriptTrigger;
use Domain\Core\Inboxes\Dto\MessageReadPayload;
use Domain\Core\Inboxes\Events\MessageRead;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Override;

/**
 * A message read in a chat. A script reads it only for a member of that chat.
 */
final readonly class MessageReadTrigger implements ScriptTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'MessageRead';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function source(): string
    {
        return MessageRead::class;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recipients(): array
    {
        return [
            'Agent',
            'User',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function values(): string
    {
        return MessageReadPayload::class;
    }

    /**
     * {@inheritDoc}
     *
     * @param  MessageRead  $occurrence
     */
    #[Override]
    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        $message = $this->messageShownTo($occurrence, $actor);

        return $message->map(static fn (Message $message): MessageReadPayload => MessageReadPayload::fromRead($message, $occurrence->readerId));
    }

    /**
     * The message of the event, when the actor is a member of its chat.
     *
     * @param  MessageRead  $occurrence
     * @param  Actor  $actor
     * @return Option<Message>
     */
    private function messageShownTo(MessageRead $occurrence, Actor $actor): Option
    {
        $inbox = Inbox::query()->whereKey($occurrence->inboxId)->option();

        $messageId = $occurrence->messageId;

        return $inbox->flatMap(static fn (Inbox $found): Option => $found->messageShownTo($actor, $messageId));
    }
}
