<?php

declare(strict_types=1);

namespace App\Engine\Shell\Parsing\Dtos;

use App\Engine\Data\JournalDto;

/**
 * Why a shell line could not be read whole, and the offset where reading stopped.
 */
final class Diagnostic extends JournalDto
{
    public function __construct(
        public readonly int $position,
        public readonly string $reason,
    ) {}
}
