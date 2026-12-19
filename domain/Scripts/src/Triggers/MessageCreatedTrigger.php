<?php

declare(strict_types=1);

namespace Domain\Scripts\Triggers;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageCreated;
use Domain\Scripts\Dto\MessageCreatedPayload;
use Illuminate\Support\Collection;
use Override;

/**
 * A message written in a chat. A script reads it only for a member of that chat.
 */
final readonly class MessageCreatedTrigger extends MessageTrigger
{
    public function __construct(InboxesApi $inboxes, private CurrentActor $current)
    {
        parent::__construct($inboxes);
    }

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
        $created = self::messageFor($occurrence->inboxId, $occurrence->messageId, $actor);
        $messages = $this->current->withoutActor(fn (): Collection => $this->inboxes->findMessages($created));

        return Option::fromValue($messages->first())->map(MessageCreatedPayload::ofMessage(...));
    }
}
