<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

use App\Engine\Data\JournalDto;

/**
 * What a chat mark needs to know about its writer before it is written: whether the writer is a member of the chat,
 * whether its run is known, and whether nobody requested that run to stop.
 */
final class MarkWriteConditions extends JournalDto
{
    public function __construct(
        public readonly bool $isMember,
        public readonly bool $isRunKnown,
        public readonly bool $isRunUnstopped,
    ) {}
}
