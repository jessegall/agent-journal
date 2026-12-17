<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Data\JournalDto;

/**
 * Words that open with the reply command: the inbox and the number of the message they answer, the answer, and the words
 * as the agent wrote them, command included.
 */
final class TaggedReplyWords extends JournalDto
{
    public function __construct(
        public readonly string $inboxId,
        public readonly int $messageNumber,
        public readonly string $body,
        public readonly string $written,
    ) {}
}
