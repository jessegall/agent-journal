<?php

declare(strict_types=1);

namespace Domain\Scripts\Dto;

use App\Engine\Data\JournalDto;
use Domain\Core\Inboxes\Resources\MessageResource;
use Domain\Scripts\Attributes\Help;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What a script reads as event when a message is read.
 */
final class MessageReadPayload extends JournalDto
{
    public function __construct(
        #[Ulid]
        #[Help('scripts.values.message_read_values.inbox_id')]
        public readonly string $inboxId,
        #[Ulid]
        #[Help('scripts.values.message_read_values.message_id')]
        public readonly string $messageId,
        #[Help('scripts.values.message_read_values.number')]
        public readonly int $number,
        #[Ulid]
        #[Help('scripts.values.message_read_values.reader_id')]
        public readonly string $readerId,
    ) {}

    /**
     * The values of the message and who read it.
     */
    public static function ofMessage(MessageResource $message, string $readerId): self
    {
        return new self($message->inboxId, $message->id, $message->number, $readerId);
    }
}
