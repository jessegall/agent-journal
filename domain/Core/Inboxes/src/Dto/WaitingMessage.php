<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Data\JournalDto;

/**
 * A message that waits for a member in one of its inboxes, with who wrote it.
 */
final class WaitingMessage extends JournalDto
{
    public function __construct(
        public readonly string $inboxId,
        public readonly string $messageId,
        public readonly string $writerId,
    ) {}
}
