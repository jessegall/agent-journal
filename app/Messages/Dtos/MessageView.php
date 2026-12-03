<?php

declare(strict_types=1);

namespace App\Messages\Dtos;

use App\Messages\ShownMessage;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One message as a reader sees it: who sent it, its text, the message it replies to and when it was sent.
 */
final class MessageView extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $inboxId,
        public readonly string $senderType,
        #[Ulid]
        public readonly string $senderId,
        public readonly string $body,
        public readonly int $number,
        #[Ulid]
        public readonly string|null $targetMessageId,
        public readonly string $sentAt,
    ) {}

    public static function fromShownMessage(ShownMessage $message): self
    {
        return new self(
            $message->id,
            $message->inboxId,
            $message->senderType,
            $message->senderId,
            $message->body,
            $message->number,
            $message->targetMessageId,
            $message->sentAt,
        );
    }
}
