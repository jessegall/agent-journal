<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Data\JournalDto;

/**
 * Final words that open with the reply command: the inbox and the number of the message they answer, and the answer.
 */
final class TaggedReplyWords extends JournalDto
{
    public function __construct(
        public readonly string $inboxId,
        public readonly int $messageNumber,
        public readonly string $body,
    ) {}
}
