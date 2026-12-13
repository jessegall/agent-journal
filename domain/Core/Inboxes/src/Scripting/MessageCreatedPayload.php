<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Scripting;

use App\Engine\Data\JournalDto;
use App\Engine\Scripting\Attributes\Help;
use Domain\Core\Inboxes\Models\Message;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What a script reads as event when a message is written.
 */
final class MessageCreatedPayload extends JournalDto
{
    public function __construct(
        #[Ulid]
        #[Help('inboxes.scripting.message_created_values.inbox_id')]
        public readonly string $inboxId,
        #[Ulid]
        #[Help('inboxes.scripting.message_created_values.message_id')]
        public readonly string $messageId,
        #[Help('inboxes.scripting.message_created_values.number')]
        public readonly int $number,
        #[Ulid]
        #[Help('inboxes.scripting.message_created_values.author_id')]
        public readonly string $authorId,
        #[Help('inboxes.scripting.message_created_values.body')]
        public readonly string $body,
    ) {}

    /**
     * The values of the message.
     */
    public static function fromMessage(Message $message): self
    {
        return new self($message->inbox_id, $message->id, $message->number, $message->actor_id, $message->body);
    }
}
