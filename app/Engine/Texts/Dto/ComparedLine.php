<?php

declare(strict_types=1);

namespace App\Engine\Texts\Dto;

use App\Engine\Data\JournalDto;

/**
 * One line of a compared text, and whether the other text lacks it.
 */
final class ComparedLine extends JournalDto
{
    public function __construct(
        public readonly string $text,
        public readonly bool $isDifferent,
    ) {}
}
