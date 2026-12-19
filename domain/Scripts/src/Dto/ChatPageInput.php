<?php

declare(strict_types=1);

namespace Domain\Scripts\Dto;

use App\Engine\Data\JournalDto;
use Domain\Scripts\Attributes\Help;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What a script gives REDIRECT Chat: the chat to open.
 */
final class ChatPageInput extends JournalDto
{
    public function __construct(
        #[Ulid]
        #[Help('scripts.values.chat_page_input.inbox_id')]
        public readonly string $inboxId,
    ) {}
}
