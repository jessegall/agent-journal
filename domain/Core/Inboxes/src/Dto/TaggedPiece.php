<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Dto;

use App\Engine\Data\JournalDto;

/**
 * A part of an agent's words that begins at a reply command or after one, and whether a line ends it.
 */
final class TaggedPiece extends JournalDto
{
    public function __construct(public readonly string $text, public readonly bool $isEnded = false) {}
}
