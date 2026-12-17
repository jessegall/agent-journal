<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Data\JournalDto;
use Domain\Core\Inboxes\Models\Message;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A message that waits for a member in one of its inboxes, with who wrote it and its number.
 */
final class WaitingMessage extends JournalDto
{
    public function __construct(
        #[Ulid]
        public readonly string $inboxId,
        #[Ulid]
        public readonly string $messageId,
        #[Ulid]
        public readonly string $writerId,
        public readonly int $number,
    ) {}

    /**
     * The message as one that waits for its reader.
     */
    public static function fromMessage(Message $message): self
    {
        return new self($message->inbox_id, $message->id, $message->actor_id, $message->number);
    }
}
