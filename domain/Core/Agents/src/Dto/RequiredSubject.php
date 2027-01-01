<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;

/**
 * A required goal with the words that name it: who wrote the message, and where.
 */
final class RequiredSubject extends JournalDto
{
    public function __construct(
        public readonly RequiredGoalItem $item,
        public readonly string $writerId,
        public readonly string $writer,
        public readonly string $chat,
    ) {}
}
