<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Scripting;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Scripting\Contracts\ScriptTrigger;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Core\Inboxes\Models\Message;
use Override;
use PhpOption\Option;

/**
 * A message written in a chat. A script reads it only for a member of that chat.
 */
final readonly class MessageCreatedTrigger implements ScriptTrigger
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'MessageCreated';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function source(): string
    {
        return MessageCreated::class;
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
        return MessageCreatedPayload::class;
    }

    /**
     * {@inheritDoc}
     *
     * @param  MessageCreated  $occurrence
     */
    #[Override]
    public function valuesFor(object $occurrence, Actor $actor): Option
    {
        return $this->messageShownTo($occurrence, $actor)->map(MessageCreatedPayload::from(...));
    }

    /**
     * The message of the event, when the actor is a member of its chat.
     *
     * @param  MessageCreated  $occurrence
     * @param  Actor  $actor
     * @return Option<Message>
     */
    private function messageShownTo(MessageCreated $occurrence, Actor $actor): Option
    {
        $inbox = Inbox::query()->withMember($actor)->whereKey($occurrence->inboxId)->option();

        return $inbox->filter(static fn (Inbox $found): bool => $found->hasMessage($occurrence->messageId))
            ->map(static fn (Inbox $found): Message => $found->getMessage($occurrence->messageId));
    }
}
