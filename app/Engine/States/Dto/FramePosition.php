<?php

declare(strict_types=1);

namespace App\Engine\States\Dto;

use App\Engine\Data\JournalDto;

/**
 * The depth a new frame takes on an actor's stack: the lowest depth is the bottom.
 */
final class FramePosition extends JournalDto
{
    public function __construct(
        public readonly int $depth,
    ) {}
}
