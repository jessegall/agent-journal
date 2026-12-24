<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;

/**
 * What a chat says above its messages, with the command that solves it.
 */
final class ChatNotice extends JournalDto
{
    public function __construct(
        public readonly string $text,
        public readonly string $command,
    ) {}
}
