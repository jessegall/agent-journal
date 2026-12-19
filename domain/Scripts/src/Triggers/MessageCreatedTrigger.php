<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Core\Inboxes\Models\Message;
use Domain\Scripts\Dto\MessageCreatedPayload;
use Override;

/**
 * A message written in a chat. A script reads it only for a member of that chat.
 */
final readonly class MessageCreatedTrigger extends MessageTrigger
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
        return $this->messageShownTo($occurrence->inboxId, $occurrence->messageId, $actor)
            ->map(MessageCreatedPayload::ofMessage(...));
    }
}
