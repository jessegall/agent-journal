<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Data\JournalDto;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Resources\MessageResource;
use Illuminate\Support\Carbon;

/**
 * A message without what it says: where it is, who wrote it and when.
 */
final class MessageHeaderValue extends JournalDto implements MessageHeader
{
    public function __construct(
        public readonly string $id,
        public readonly string $inboxId,
        public readonly string $actorId,
        public readonly int $number,
        public readonly Carbon $createdAt,
    ) {}

    /**
     * The header of a message read with only the columns a header needs.
     */
    public static function fromMessage(Message $message): self
    {
        return new self(
            $message->id,
            $message->inbox_id,
            $message->actor_id,
            $message->number,
            $message->created_at,
        );
    }

    /**
     * The header of a message a command gave back.
     */
    public static function fromMessageResource(MessageResource $message): self
    {
        return new self($message->id, $message->inboxId, $message->actorId, $message->number, $message->createdAt);
    }
}
