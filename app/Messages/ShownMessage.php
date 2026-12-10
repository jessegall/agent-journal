<?php

declare(strict_types=1);

namespace App\Messages;

use App\Messages\Resources\MessageResource;

/**
 * One message as a reader is shown it: who sent it, its text, the message it replies to and when it was sent.
 *
 * @deprecated
 */
final readonly class ShownMessage
{
    public function __construct(
        public string $id,
        public string $inboxId,
        public string $senderType,
        public string $senderId,
        public string $body,
        public int $number,
        public string|null $targetMessageId = null,
        public string|null $sentAt = null,
    ) {}

    public static function of(MessageResource $message): self
    {
        $sentAt = $message->createdAt?->toIso8601String();

        return new self(
            $message->id,
            $message->inboxId,
            $message->senderType,
            $message->senderId,
            $message->body,
            $message->number,
            $message->targetMessageId,
            $sentAt,
        );
    }
}
