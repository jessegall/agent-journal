<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Data;

use App\Engine\Data\JournalData;
use Domain\Core\Inboxes\Contracts\MessageHeader;
use Domain\Core\Inboxes\Models\Message;
use Domain\Core\Inboxes\Resources\MessageResource;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * A message without what it says: where it is, who wrote it and when.
 */
final class MessageHeaderData extends JournalData implements MessageHeader
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $inboxId,
        #[Ulid]
        public readonly string $actorId,
        public readonly int $number,
        public readonly Carbon $createdAt,
        public readonly int $version,
        public readonly bool $isFromPage,
        public readonly bool $requestsAnswer,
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
            $message->version,
            $message->is_from_page,
            $message->requests_answer,
        );
    }

    /**
     * The header of a message a command gave back.
     */
    public static function fromMessageResource(MessageResource $message): self
    {
        return new self(
            $message->id,
            $message->inboxId,
            $message->actorId,
            $message->number,
            $message->createdAt,
            $message->version,
            $message->isFromPage,
            $message->requestsAnswer,
        );
    }
}
