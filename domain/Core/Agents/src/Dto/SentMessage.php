<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Dto;

use App\Engine\Data\JournalDto;

/**
 * One of several agents that got the same message, with where it stands.
 */
final class SentMessage extends JournalDto
{
    public function __construct(
        public readonly string $name,
        public readonly string $inbox,
        public readonly int $number,
    ) {}
}
