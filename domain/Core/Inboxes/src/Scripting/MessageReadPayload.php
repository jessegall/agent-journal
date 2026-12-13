<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Scripting;

use App\Engine\Data\JournalDto;
use App\Engine\Scripting\Attributes\Help;
use Domain\Core\Inboxes\Models\Message;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What a script reads as event when a message is read.
 */
final class MessageReadPayload extends JournalDto
{
    public function __construct(
        #[Ulid]
        #[Help('inboxes.scripting.message_read_values.inbox_id')]
        public readonly string $inboxId,
        #[Ulid]
        #[Help('inboxes.scripting.message_read_values.message_id')]
        public readonly string $messageId,
        #[Help('inboxes.scripting.message_read_values.number')]
        public readonly int $number,
        #[Ulid]
        #[Help('inboxes.scripting.message_read_values.reader_id')]
        public readonly string $readerId,
    ) {}

    /**
     * The values of the message and who read it.
     */
    public static function fromRead(Message $message, string $readerId): self
    {
        return new self($message->inbox_id, $message->id, $message->number, $readerId);
    }
}
