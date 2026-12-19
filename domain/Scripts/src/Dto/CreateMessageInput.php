<?php

declare(strict_types=1);

namespace Domain\Scripts\Dto;

use App\Engine\Data\JournalDto;
use Domain\Scripts\Attributes\Help;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What a script gives to write a message in a chat.
 */
final class CreateMessageInput extends JournalDto
{
    public function __construct(
        #[Ulid]
        #[Help('scripts.values.create_message_input.inbox_id')]
        public readonly string $inboxId,
        #[Help('scripts.values.create_message_input.body')]
        public readonly string $body,
    ) {}
}
