<?php

declare(strict_types=1);

namespace Domain\Scripts\Dto;

use App\Engine\Data\JournalDto;
use Domain\Scripts\Attributes\Help;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What a script reads as hook when a user is about to send a message.
 */
final class CreateMessageRequestedPayload extends JournalDto
{
    public function __construct(
        #[Ulid]
        #[Help('scripts.values.create_message_requested_payload.inbox_id')]
        public readonly string $inboxId,
        #[Help('scripts.values.create_message_requested_payload.body')]
        public readonly string $body,
    ) {}
}
