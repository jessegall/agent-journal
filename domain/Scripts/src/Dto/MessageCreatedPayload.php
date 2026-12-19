<?php

declare(strict_types=1);

namespace Domain\Scripts\Dto;

use App\Engine\Data\JournalDto;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Scripts\Attributes\Help;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What a script reads as event when a message is written.
 */
final class MessageCreatedPayload extends JournalDto
{
    public function __construct(
        #[Ulid]
        #[Help('scripts.values.message_created_values.inbox_id')]
        public readonly string $inboxId,
        #[Ulid]
        #[Help('scripts.values.message_created_values.message_id')]
        public readonly string $messageId,
        #[Help('scripts.values.message_created_values.number')]
        public readonly int $number,
        #[Ulid]
        #[Help('scripts.values.message_created_values.author_id')]
        public readonly string $authorId,
        #[Help('scripts.values.message_created_values.body')]
        public readonly string $body,
    ) {}

    /**
     * The values of the message.
     */
    public static function ofMessage(MessageResource $message): self
    {
        return new self($message->inboxId, $message->id, $message->number, $message->actorId, $message->body);
    }
}
